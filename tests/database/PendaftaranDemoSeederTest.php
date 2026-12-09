<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use Modules\Berkas\Database\Seeds\InstallSeeder as BerkasInstallSeeder;
use Modules\Berkas\Models\DocumentTypeModel;
use Modules\Berkas\Models\StudentDocumentModel;
use Modules\Berkas\Models\StudentDocumentVersionModel;
use Modules\Pendaftaran\Database\Seeds\DemoSeeder;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pendaftaran\Models\ClassStatementModel;
use Modules\Pendaftaran\Models\ClassTypeModel;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pendaftaran\Models\RegistrationWaveModel;
use Modules\Pendaftaran\Services\WaveResolver;
use Tests\Support\Database\FastDatabase;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * Development data (spmb:install --demo) on the new schema: a second class, three waves with times,
 * 30 registrations through RegistrationService and one complete example with its documents.
 *
 * @internal
 */
final class PendaftaranDemoSeederTest extends CIUnitTestCase
{
    use FastDatabase;
    use RegistrationFixtures;

    protected $namespace;
    protected $refresh = true;

    public function testSeedsClassesWavesAndRegistrationsOnce(): void
    {
        $seeder = new DemoSeeder(config('Database'));
        $seeder->run();

        $yearId = model(AcademicYearModel::class, false)->currentId();
        $waves  = model(RegistrationWaveModel::class, false)->forYear($yearId);
        $model  = model(RegistrationModel::class, false);

        $this->assertSame([1, 2, 3], array_map('intval', array_column($waves, 'number')));
        $this->assertSame('Gelombang 1', (new WaveResolver())->resolve($yearId)['name'], 'the first wave is open now');
        $this->assertNotNull(model(ClassTypeModel::class, false)->byCode(2), 'the Tahfidz class');
        $this->assertSame(['data_benar', 'siap_mondok'], array_column(model(ClassStatementModel::class, false)->forClass((int) model(ClassTypeModel::class, false)->byCode(2)['id']), 'code'));
        $this->assertSame('draft', model(AcademicYearModel::class, false)->byCode('2028/2029')['status'] ?? null, 'the next year as a draft');
        $this->assertNotNull($waves[0]['announcement_at']);
        $this->assertSame(31, $model->where('academic_year_id', $yearId)->countAllResults());
        $this->assertGreaterThanOrEqual(2, $model->where('possible_duplicate', 1)->countAllResults());
        $this->assertGreaterThan(0, $model->where('method', 'mandiri')->countAllResults());
        $this->assertGreaterThan(0, $model->where('method', 'dibantu')->countAllResults());
        $this->assertGreaterThan(0, $model->where('channel', 'admin')->countAllResults(), 'a few on the backup form');
        $this->assertGreaterThan(0, $model->where('class_type_id', (int) model(ClassTypeModel::class, false)->byCode(2)['id'])->countAllResults());
        $this->assertSame(0, $model->where('registered_at >', date('Y-m-d H:i:s'))->countAllResults());

        // Every registration has a history entry and a consent record; numbers come from one counter.
        $this->assertSame(31, db_connect()->table('registration_history')->where('area', 'status')->where('from_value', null)->countAllResults());
        $this->assertGreaterThanOrEqual(31, db_connect()->table('consent_records')->countAllResults());
        $this->seeInDatabase('registration_counters', ['scope' => 'year:' . $yearId, 'last_number' => 31]);

        $seeder->run();
        $this->assertCount(3, model(RegistrationWaveModel::class, false)->forYear($yearId));
        $this->assertSame(2, model(AcademicYearModel::class, false)->countAllResults());
        $this->assertSame(31, $model->where('academic_year_id', $yearId)->countAllResults());
        $this->assertFalse($seeder->example['created']);
    }

    public function testCreatesOneCompleteExample(): void
    {
        db_connect()->table('ref_sekolah')->insert(['npsn' => '99020001', 'name' => 'MI NU MIFTAHUL HUDA', 'level' => 'MI', 'regency' => 'Kab. Kudus', 'is_active' => 1]);
        $schoolId = (int) db_connect()->insertID();
        (new BerkasInstallSeeder(config('Database')))->run();
        $this->makeStaff('panitia');

        $seeder = new DemoSeeder(config('Database'));
        $seeder->run();

        $row = $seeder->example['applicant'];
        $this->assertTrue($seeder->example['created']);
        $this->assertNotNull($seeder->example['token']);
        $this->assertSame(DemoSeeder::EXAMPLE_NAME, $row['full_name']);
        $this->assertSame($schoolId, (int) $row['origin_school_id']);
        $this->assertSame('MI', $row['origin_school_type']);
        $this->assertSame('1', (string) $row['has_guardian']);
        $this->assertNotEmpty($row['notes']);
        $this->assertSame('verified', $row['status']);
        $this->assertSame(['33', '33.19', '33.19.02', '33.19.02.2021'], [$row['province_code'], $row['regency_code'], $row['district_code'], $row['village_code']]);
        $this->assertCount(3, db_connect()->table('guardians')->where('student_id', $row['student_id'])->get()->getResultArray());

        // Upload types uploaded and accepted, paper types received: the documents are complete.
        $documents = model(StudentDocumentModel::class, false)->forRegistration((int) $row['id']);
        $this->assertCount(count(model(DocumentTypeModel::class, false)->active()), $documents);
        $this->assertSame(['diterima'], array_values(array_unique(array_column($documents, 'status'))));
        $this->assertSame('complete', model(RegistrationModel::class, false)->find((int) $row['id'])['document_status']);

        foreach ($documents as $document) {
            if ($document['current_version_id'] !== null) {
                $version = model(StudentDocumentVersionModel::class, false)->find((int) $document['current_version_id']);
                @unlink(WRITEPATH . 'uploads/berkas/' . $version['file_path']);
            }
        }

        // The other demo children live in Kudus, Pati, Jepara and Demak; a few addresses are typed by hand.
        $regencies = array_column(db_connect()->table('students')->select('regency_code')->distinct()->where('regency_code IS NOT NULL', null, false)->get()->getResultArray(), 'regency_code');
        sort($regencies);
        $this->assertSame(['33.18', '33.19', '33.20', '33.21'], $regencies);
        $this->assertGreaterThan(0, db_connect()->table('students')->where('village_code', null)->countAllResults());

        // Running again adds nothing.
        (new DemoSeeder(config('Database')))->run();
        $this->assertSame(1, model(RegistrationModel::class, false)->listing()->where('s.full_name', DemoSeeder::EXAMPLE_NAME)->countAllResults());
    }
}
