<?php

declare(strict_types=1);

use CodeIgniter\I18n\Time;
use CodeIgniter\Test\CIUnitTestCase;
use Modules\DaftarUlang\Services\ReregistrationExport;
use Modules\DaftarUlang\Services\ReregistrationList;
use Modules\DaftarUlang\Services\ReregistrationStats;
use Modules\Pendaftaran\Models\GuardianModel;
use Modules\Pendaftaran\Services\RegistrationExport;
use Modules\Pengumuman\Models\AdmissionResultModel;
use Modules\Pengumuman\Models\AnnouncementModel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Support\Database\FastDatabase;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * The Excel file of Data Daftar Ulang (overhaul stage 15, D-160): labels, text cells, paper originals counted,
 * and never economic data or interview answers (D-126), even when an interview holds an amount and a band.
 *
 * @internal
 */
final class DaftarUlangExportTest extends CIUnitTestCase
{
    use FastDatabase;
    use RegistrationFixtures;

    protected $namespace;
    protected $refresh = true;

    /**
     * @param array<string, mixed> $registration
     *
     * @return array<string, mixed>
     */
    private function accepted(array $registration = []): array
    {
        $announcement = (int) model(AnnouncementModel::class, false)->insert([
            'academic_year_id' => $this->currentYearId(),
            'kind'             => 'result',
            'slug'             => 'hasil-' . bin2hex(random_bytes(3)),
            'title'            => 'Hasil Seleksi',
            'body'             => 'Isi.',
            'status'           => 'published',
            'publish_at'       => Time::now()->subHours(1)->toDateTimeString(),
        ]);
        $row = $this->makeRegistration($registration);
        model(AdmissionResultModel::class, false)->insert([
            'registration_id' => $row['id'], 'outcome' => 'diterima', 'class_type_id' => $this->regularClassId(),
            'status'          => 'published', 'announcement_id' => $announcement,
        ]);

        return $row;
    }

    public function testRowsAndSheetHoldNoEconomicData(): void
    {
        $reg = $this->accepted(['full_name' => '=HYPERLINK("x")', 'nisn' => '0012345678', 'gender' => 'P', 'birth_date' => '2015-05-17']);
        $this->makeRegistration(['full_name' => 'Belum Diterima']);
        $db = db_connect();

        $guardian = (int) model(GuardianModel::class, false)->insert(['student_id' => $reg['student_id'], 'relation' => 'mother', 'name' => 'Ibu Sari']);
        $db->table('interviews')->insert(['registration_id' => $reg['id'], 'status' => 'dalam_proses']);
        $interviewId = (int) $db->insertID();
        $band        = $db->table('income_bands')->orderBy('id')->get(1)->getRowArray();
        $occupation  = $db->table('occupations')->orderBy('id')->get(1)->getRowArray();
        $education   = $db->table('education_levels')->orderBy('id', 'DESC')->get(1)->getRowArray();
        $db->table('interview_guardians')->insert([
            'interview_id'       => $interviewId, 'guardian_id' => $guardian, 'occupation_id' => $occupation['id'],
            'education_level_id' => $education['id'], 'income_status' => 'known', 'income_amount' => '4321987.00', 'dependants' => 5,
        ]);
        // A band too (the service never stores both; the export must show neither).
        $db->table('interview_guardians')->where('interview_id', $interviewId)->update(['income_band_id' => $band['id']]);
        $db->table('registrations')->where('id', $reg['id'])->update(['interview_status' => 'dalam_proses']);

        $db->table('document_types')->insert(['code' => 'akta_asli', 'name' => 'Akta Asli', 'is_required' => 1]);
        $first = (int) $db->insertID();
        $db->table('document_types')->insert(['code' => 'kk_asli2', 'name' => 'KK Asli', 'is_required' => 1]);
        $second = (int) $db->insertID();
        $db->table('reregistration_documents')->insert(['registration_id' => $reg['id'], 'document_type_id' => $first, 'received_at' => '2027-03-01 08:00:00', 'returned_at' => '2027-03-01 08:05:00']);
        $db->table('reregistration_documents')->insert(['registration_id' => $reg['id'], 'document_type_id' => $second, 'note' => 'Menyusul']);

        $list   = new ReregistrationList($this->currentYearId());
        $export = new ReregistrationExport();
        $rows   = $export->rows($list->builder());

        $this->assertCount(1, $rows, 'only eligible children');
        $this->assertSame(ReregistrationExport::COLUMNS, array_keys($rows[0]));
        $this->assertSame('Perempuan', $rows[0]['gender']);
        $this->assertSame('17 Mei 2015', $rows[0]['birthDate']);
        $this->assertSame('Kelas Reguler', $rows[0]['class']);
        $this->assertSame('Belum daftar ulang', $rows[0]['reregistration']);
        $this->assertSame('Belum lengkap', $rows[0]['administration']);
        $this->assertSame('Sedang berjalan', $rows[0]['interview']);
        $this->assertSame('1', $rows[0]['originals'], 'received (and returned) counts; a row without received_at does not');
        $this->assertSame('', $rows[0]['proofNumber']);

        foreach (ReregistrationExport::COLUMNS as $key) {
            $this->assertDoesNotMatchRegularExpression('/income|occupation|education|dependant|note|reason/i', $key);
        }

        $file = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($file, RegistrationExport::xlsx($export->spreadsheet($rows)));
        $sheet = IOFactory::load($file)->getActiveSheet();
        unlink($file);

        $data = $sheet->toArray();
        $this->assertSame('Nomor pendaftaran', $data[0][0]);

        foreach ($data[0] as $column) {
            $this->assertDoesNotMatchRegularExpression('/penghasilan|pekerjaan|pendidikan|tanggungan|catatan|alasan/i', (string) $column);
        }

        $cells = implode('|', array_map('strval', $data[1]));

        foreach (['4321987', '4.321.987', (string) $band['label'], (string) $occupation['label'], (string) $education['label'], 'Ibu Sari'] as $secret) {
            $this->assertStringNotContainsString($secret, $cells);
        }

        $row = array_combine($data[0], $data[1]);
        $this->assertSame('0012345678', $row['NISN']);
        $this->assertSame('=HYPERLINK("x")', $row['Nama lengkap']);
        $this->assertSame('s', $sheet->getCell([2, 2])->getDataType());
    }

    public function testStatsCountEligibleChildrenPerStatus(): void
    {
        $a = $this->accepted();
        $this->accepted();
        $this->makeRegistration();
        db_connect()->table('registrations')->where('id', $a['id'])->update(['reregistration_status' => 'mengundurkan_diri', 'interview_status' => 'selesai']);

        $counts = (new ReregistrationStats(new ReregistrationList($this->currentYearId())))->counts();

        $this->assertSame(2, $counts['total']);
        $this->assertSame(1, $counts['interviewDone']);
        $this->assertSame(['belum' => 1, 'dalam_proses' => 0, 'sudah' => 0, 'mengundurkan_diri' => 1, 'batal' => 0], $counts['statuses']);
    }
}
