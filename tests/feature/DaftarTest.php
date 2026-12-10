<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\TestResponse;
use Config\Services;
use Modules\Berkas\Models\DocumentTypeModel;
use Modules\Berkas\Models\StudentDocumentVersionModel;
use Modules\Berkas\Services\TemplateStorage;
use Modules\Pendaftaran\Controllers\Daftar;
use Modules\Pendaftaran\Models\ClassStatementModel;
use Modules\Pendaftaran\Models\GuardianModel;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pendaftaran\Models\RegistrationWaveModel;
use Tests\Support\Berkas\BerkasTestHelpers;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;

/**
 * Public registration /daftar (overhaul stage 5): the props of the React form, the closed states, the
 * checks that refuse a form without issuing a number, the upload drafts of the documents step and the
 * success page shown once.
 *
 * @internal
 */
final class DaftarTest extends CIUnitTestCase
{
    use BerkasTestHelpers;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        Services::resetSingle('applicantAccess');
        $this->resetThrottle();
        $this->seedTypes();
        setting('Pendaftaran.numberFormat', '{YY}{G}{K}{NNN}');
    }

    protected function tearDown(): void
    {
        $this->removeStoredFiles();
        $this->resetThrottle();

        foreach (['numberFormat', 'onlineOpen', 'formFields'] as $key) {
            setting()->forget('Pendaftaran.' . $key);
        }

        parent::tearDown();
    }

    public function testOpenFormProps(): void
    {
        $tahfidz = $this->makeTahfidz();
        $this->makeWave(['name' => 'Gelombang 1', 'closes_at' => '2099-01-05 08:00:59']);
        setting('Pendaftaran.formFields', ['religion' => 'hidden', 'kk_number' => 'staff', 'nik' => 'required']);

        $letter = $this->type('sk-aktif');
        $stored = (new TemplateStorage())->store(SUPPORTPATH . 'Berkas/pack/berkas-contoh/sk-aktif.pdf', 'contoh.pdf');
        model(DocumentTypeModel::class, false)->update($letter['id'], $stored + ['template_enabled' => 1, 'template_label' => 'Unduh contoh surat']);

        $this->assertInertia($this->withSession()->get('daftar'), 'Pendaftaran/Daftar', function (array $props) use ($tahfidz, $letter): void {
            $this->assertNull($props['closed']);
            $this->assertSame('2027/2028', $props['academicYear']);
            $this->assertSame('Gelombang 1', $props['wave']['name']);
            $this->assertSame('2099-01-05 08:00:59', $props['wave']['closesAt']);
            $this->assertSame('Senin, 5 Januari 2099 pukul 08.00 WIB', $props['wave']['closesAtLabel']);

            $this->assertSame(['Kelas Reguler', 'Kelas Tahfidz'], array_column($props['classes'], 'name'));
            $this->assertSame([1, 2], array_column($props['classes'], 'code'));
            $this->assertSame('Program hafalan Al-Qur\'an.', $props['classes'][1]['description']);

            $this->assertSame(['data_benar', 'siap_mondok'], array_column($props['statements'], 'code'));
            $this->assertSame([null, $tahfidz], array_column($props['statements'], 'classTypeId'));
            $this->assertTrue($props['statements'][1]['required']);
            $this->assertSame(1, $props['statements'][1]['version']);

            $this->assertSame('required', $props['fields']['full_name']);
            $this->assertSame('required', $props['fields']['nik']);
            $this->assertSame('optional', $props['fields']['rt']);
            $this->assertArrayNotHasKey('religion', $props['fields'], 'hidden');
            $this->assertArrayNotHasKey('kk_number', $props['fields'], 'staff only');
            $this->assertSame(['full_name', 'gender'], array_slice(array_keys($props['fields']), 0, 2), 'form order');

            $this->assertSame(['foto', 'sk-aktif'], array_column($props['documents'], 'code'), 'in-form uploads only');
            $doc = $props['documents'][1];
            $this->assertSame((int) $letter['id'], $doc['id']);
            $this->assertTrue($doc['required']);
            $this->assertSame(['image/jpeg', 'image/png', 'application/pdf', '.jpg', '.jpeg', '.png', '.pdf'], $doc['accept']);
            $this->assertSame('JPG, PNG atau PDF', $doc['formats']);
            $this->assertSame(5120 * 1024, $doc['maxBytes']);
            $this->assertSame(['url' => site_url('berkas/contoh/sk-aktif'), 'label' => 'Unduh contoh surat'], $doc['template']);
            $this->assertNull($props['documents'][0]['template']);
            $this->assertSame([], $props['uploads']);

            $this->assertSame(site_url('daftar'), $props['links']['submit']);
            $this->assertSame(site_url('daftar/berkas'), $props['links']['upload']);
            $this->assertSame(site_url('daftar/berkas/hapus'), $props['links']['removeUpload']);
            $this->assertSame(site_url('cek-status'), $props['links']['status']);
            $this->assertArrayHasKey('schoolSearch', $props['links']);
            $this->assertArrayHasKey('site', $props);
            $this->assertSame('Formulir Pendaftaran', $props['t']['Daftar']['title']);
        });

        $this->assertArrayHasKey(Daftar::DRAFT_KEY, $_SESSION, 'the draft token stays in the session');
        $this->assertStringNotContainsString($_SESSION[Daftar::DRAFT_KEY], (string) $this->withSession()->get('daftar')->response()->getBody());
    }

    public function testUploadsShowOnTheFormAndCanBeRemoved(): void
    {
        $this->makeWave();
        $foto = $this->type('foto');

        $data = $this->upload((int) $foto['id'], 'camera-rotated.jpg', 'foto saya.jpg');
        $data->assertStatus(200);
        // The CSRF token regenerates after every POST: the answer carries the fresh one for the next upload.
        $data->assertCookie('XSRF-TOKEN');
        $this->assertSame(['documentTypeId' => (int) $foto['id'], 'name' => 'foto saya.jpg'], array_intersect_key(json_decode($data->getJSON(), true)['upload'], ['documentTypeId' => 1, 'name' => 1]));

        $this->upload((int) $this->type('sk-aktif')['id'], 'sample.pdf', 'surat.pdf')->assertStatus(200);

        $this->assertInertia($this->withSession()->get('daftar'), 'Pendaftaran/Daftar', function (array $props) use ($foto): void {
            $this->assertSame([(int) $foto['id'], (int) $this->type('sk-aktif')['id']], array_column($props['uploads'], 'documentTypeId'));
            $this->assertSame('surat.pdf', $props['uploads'][1]['name']);
            $this->assertGreaterThan(0, $props['uploads'][1]['size']);
        });

        $removed = $this->withSession()->post('daftar/berkas/hapus', ['document_type_id' => (string) $foto['id']]);
        $removed->assertStatus(200);
        $this->assertSame(['ok' => true], json_decode($removed->getJSON(), true));
        $this->seeNumRecords(1, 'upload_drafts', []);
        $this->dontSeeInDatabase('upload_drafts', ['document_type_id' => $foto['id']]);
    }

    public function testUploadRefusesWrongFilesAndTypes(): void
    {
        $this->makeWave();
        $foto = $this->type('foto');

        $wrong = $this->upload((int) $foto['id'], 'sample.pdf', 'foto.pdf');
        $wrong->assertStatus(422);
        $this->assertNotSame('', json_decode($wrong->getJSON(), true)['message']);

        foreach (['kk', null] as $code) {
            $id     = $code === null ? 9999 : (int) $this->type($code)['id'];
            $result = $this->upload($id, 'sample.pdf', 'kk.pdf');
            $result->assertStatus(422);
            $this->assertSame(lang('Daftar.documents.failed'), json_decode($result->getJSON(), true)['message']);
        }

        $this->seeNumRecords(0, 'upload_drafts', []);

        setting('Pendaftaran.onlineOpen', false);
        $closed = $this->upload((int) $foto['id'], 'camera-rotated.jpg', 'foto.jpg');
        $closed->assertStatus(403);
        $this->assertSame(lang('Daftar.errors.closed'), json_decode($closed->getJSON(), true)['message']);
    }

    public function testClosedStates(): void
    {
        // No wave open now, a later one opens on a Monday morning.
        $this->makeWave(['name' => 'Gelombang 2', 'opens_at' => '2099-01-05 08:00:00', 'closes_at' => '2099-01-31 23:59:59']);
        $this->assertClosed('no_wave', function (array $closed): void {
            $this->assertSame(['name' => 'Gelombang 2', 'opensAt' => '2099-01-05 08:00:00', 'opensAtLabel' => 'Senin, 5 Januari 2099 pukul 08.00 WIB'], $closed['nextWave']);
        });

        $en = $this->inertiaPage($this->withSession()->get('en/daftar'))['props'];
        $this->assertSame('Monday, 5 January 2099 at 08:00 WIB', $en['closed']['nextWave']['opensAtLabel']);
        $this->assertSame(site_url('en/daftar'), $en['links']['submit'], 'the form posts to the page language');

        // Full wave (quota closes the public form).
        $wave = $this->makeWave(['quota' => 1, 'quota_mode' => 'close']);
        $this->makeRegistration(['wave_id' => $wave]);
        $this->assertClosed('full');

        // The year's numbers are used up (D-117).
        model(RegistrationWaveModel::class, false)->update($wave, ['quota_mode' => 'none']);
        setting('Pendaftaran.numberFormat', '{YY}{G}{K}{N}');
        db_connect()->table('registration_counters')->insert(['scope' => 'year:' . $this->currentYearId(), 'last_number' => 9, 'updated_at' => date('Y-m-d H:i:s')]);
        $this->assertClosed('sequence_full');

        setting('Pendaftaran.onlineOpen', false);
        $this->assertClosed('switched_off');
    }

    public function testSequenceFullRefusesTheFormWithoutANumber(): void
    {
        $this->makeWave();
        $this->uploadRequired();
        setting('Pendaftaran.numberFormat', '{YY}{G}{K}{N}');
        db_connect()->table('registration_counters')->insert(['scope' => 'year:' . $this->currentYearId(), 'last_number' => 9, 'updated_at' => date('Y-m-d H:i:s')]);

        $result = $this->withSession()->post('daftar', $this->input());
        $result->assertRedirectTo(site_url('daftar'));
        $this->assertSame(lang('Daftar.errors.closed'), $_SESSION['error']);
        $this->seeNumRecords(0, 'registrations', []);
        $this->seeInDatabase('registration_counters', ['last_number' => 9]);
    }

    public function testClosedWaveRefusesTheForm(): void
    {
        $this->makeWave(['opens_at' => '2099-01-05 08:00:00', 'closes_at' => '2099-01-31 23:59:59']);

        $this->withSession()->post('daftar', $this->input())->assertRedirectTo(site_url('daftar'));
        $this->assertSame(lang('Daftar.errors.closed'), $_SESSION['error']);
        $this->seeNumRecords(0, 'registrations', []);
        $this->dontSeeInDatabase('registration_counters', ['last_number >' => 0]);
    }

    public function testHoneypotSavesNothing(): void
    {
        $this->makeWave();
        $this->uploadRequired();

        $this->withSession()->post('daftar', $this->input(['website' => 'http://spam.example']))->assertRedirectTo(site_url('daftar'));
        $this->seeNumRecords(0, 'registrations', []);
        $this->assertArrayNotHasKey('errors', $_SESSION);
    }

    public function testMissingStatementRefusesWithoutANumber(): void
    {
        $tahfidz = $this->makeTahfidz();
        $this->makeWave();
        $this->uploadRequired();
        $general = $this->statementIds(null);

        $result = $this->withSession()->post('daftar', $this->input(['class_type_id' => (string) $tahfidz, 'statements' => $general]));
        $result->assertRedirectTo(site_url('daftar'));
        $this->assertSame(['statements' => lang('Daftar.errors.statements')], $_SESSION['errors']);
        $this->seeNumRecords(0, 'registrations', []);
        $this->dontSeeInDatabase('registration_counters', ['last_number >' => 0]);

        // The errors reach the page's `errors` prop.
        $this->assertInertia($this->withSession()->get('daftar'), 'Pendaftaran/Daftar', function (array $props): void {
            $this->assertSame(lang('Daftar.errors.statements'), $props['errors']['statements']);
        });
    }

    public function testMissingInFormFileRefusesWithoutANumber(): void
    {
        $this->makeWave();
        $foto   = $this->type('foto');
        $letter = $this->type('sk-aktif');
        $this->upload((int) $foto['id'], 'camera-rotated.jpg', 'foto.jpg')->assertStatus(200);

        $this->withSession()->post('daftar', $this->input())->assertRedirectTo(site_url('daftar'));
        $this->assertSame(['documents.' . $letter['id'] => 'Surat Keterangan Aktif dari SD/MI belum diunggah.'], $_SESSION['errors']);
        $this->seeNumRecords(0, 'registrations', []);
        $this->dontSeeInDatabase('registration_counters', ['last_number >' => 0]);
        $this->seeNumRecords(1, 'upload_drafts', []);
    }

    public function testValidationErrors(): void
    {
        $this->makeWave();
        $this->uploadRequired();

        $this->withSession()->post('daftar', $this->input(['full_name' => '', 'nisn' => '12345', 'father_name' => '', 'mother_name' => '', 'contact_phone' => '12', 'method' => 'x']));
        $errors = $_SESSION['errors'];
        $this->assertSame('Nama lengkap wajib diisi.', $errors['full_name']);
        $this->assertSame('NISN harus 10 angka.', $errors['nisn']);
        $this->assertSame(lang('Daftar.errors.parentName'), $errors['father_name']);
        $this->assertSame(lang('Daftar.method.required'), $errors['method']);
        $this->assertStringContainsString('Nomor WhatsApp utama', $errors['contact_phone']);

        $this->resetThrottle();
        $this->withSession()->post('daftar', $this->input(['has_guardian' => '1', 'guardian_name' => '']));
        $this->assertSame(['guardian_name' => lang('Daftar.errors.guardianName')], $_SESSION['errors']);

        $this->seeNumRecords(0, 'registrations', []);
        $this->dontSeeInDatabase('registration_counters', ['last_number >' => 0]);
    }

    public function testTooManySubmitsAreRefused(): void
    {
        $this->makeWave();

        for ($i = 0; $i < Daftar::SUBMITS_PER_MINUTE; $i++) {
            $this->withSession()->post('daftar', $this->input(['full_name' => '']));
        }

        $this->withSession()->post('daftar', $this->input())->assertRedirectTo(site_url('daftar'));
        $this->assertSame(lang('Daftar.errors.tooMany'), $_SESSION['error']);
    }

    public function testRegularRegistrationSucceedsAndTheSuccessPageShowsOnce(): void
    {
        $wave            = $this->makeWave(['name' => 'Gelombang 1', 'test_schedule_pending' => 1]);
        [$foto, $letter] = $this->uploadRequired();

        $result = $this->withSession()->post('daftar', $this->input(['nik' => '3319.0117.0515.0001', 'rt' => '1', 'rw' => '02', 'postal_code' => '59312', 'child_order' => '2', 'siblings_count' => '3']));
        $result->assertRedirectTo(site_url('daftar/selesai'));

        $row = model(RegistrationModel::class, false)->withStudent((int) model(RegistrationModel::class, false)->first()['id']);
        $this->assertSame('2711001', $row['registration_number'], 'year, wave 1, class 1, first number');
        $this->assertSame($wave, (int) $row['wave_id']);
        $this->assertSame(['mandiri', 'public'], [$row['method'], $row['channel']]);
        $this->assertSame('081234567890', $row['contact_phone']);
        $this->assertSame(['3319011705150001', '1', '02', '59312', '2', '3'], [$row['nik'], $row['rt'], $row['rw'], $row['postal_code'], (string) $row['child_order'], (string) $row['siblings_count']]);
        $this->assertSame('SD Negeri 1 Kudus', $row['origin_school_name']);
        $this->assertSame(['father', 'mother'], array_keys(model(GuardianModel::class, false)->forStudent((int) $row['student_id'])));

        $this->seeInDatabase('consent_records', ['registration_id' => $row['id'], 'statement_code' => 'data_benar', 'version' => 1, 'answer' => 1, 'ip_address' => '0.0.0.0']);
        $this->seeInDatabase('student_documents', ['registration_id' => $row['id'], 'document_type_id' => $foto, 'status' => 'diunggah']);
        $this->seeInDatabase('student_documents', ['registration_id' => $row['id'], 'document_type_id' => $letter, 'status' => 'diunggah']);
        $this->assertSame(2, model(StudentDocumentVersionModel::class, false)->countAllResults());
        $this->seeNumRecords(0, 'upload_drafts', []);
        $this->assertArrayNotHasKey(Daftar::DRAFT_KEY, $_SESSION, 'the draft token is cleared');
        $this->assertSame((int) $row['id'], service('applicantAccess')->id());

        $this->assertInertia($this->withSession()->get('daftar/selesai'), 'Pendaftaran/DaftarSelesai', function (array $props): void {
            $done = $props['done'];
            $this->assertSame(['2711001', 'Ahmad Fauzi', 'Kelas Reguler', 'Gelombang 1', 'mandiri'], [$done['number'], $done['name'], $done['className'], $done['waveName'], $done['method']]);
            $this->assertMatchesRegularExpression('#^https?://.+/tautan/[A-Za-z0-9_-]{43}$#', $done['link']);
            $this->assertTrue($props['testPending']);
            $this->assertContains(['name' => 'Kartu Keluarga', 'due' => 'reregistration'], $props['paperDocuments']);
            $this->assertNotContains('Pas Foto', array_column($props['paperDocuments'], 'name'));
            $this->assertSame(['status' => site_url('cek-status'), 'home' => site_url('/')], $props['links']);
        });

        // A reload goes to the status check.
        $this->withSession()->get('daftar/selesai')->assertRedirectTo(site_url('cek-status'));
    }

    public function testTahfidzRegistrationWithGuardianAndAssistedMethod(): void
    {
        $tahfidz = $this->makeTahfidz();
        $this->makeWave();
        $this->uploadRequired();

        $result = $this->withSession()->post('daftar', $this->input([
            'class_type_id'     => (string) $tahfidz,
            'method'            => 'dibantu',
            'statements'        => $this->statementIds($tahfidz),
            'has_guardian'      => '1',
            'guardian_name'     => 'Nenek Aminah',
            'guardian_relation' => 'Nenek',
            'mother_name'       => '',
        ]));
        $result->assertRedirectTo(site_url('daftar/selesai'));

        $row = model(RegistrationModel::class, false)->first();
        $this->assertSame('2712001', $row['registration_number']);
        $this->assertSame(['dibantu', '1'], [$row['method'], (string) $row['has_guardian']]);
        $guardians = model(GuardianModel::class, false)->forStudent((int) $row['student_id']);
        $this->assertSame(['father', 'guardian'], array_keys($guardians));
        $this->assertSame(['Nenek Aminah', 'Nenek'], [$guardians['guardian']['name'], $guardians['guardian']['guardian_relation']]);

        $statement = model(ClassStatementModel::class, false)->where('code', 'siap_mondok')->first();
        $this->seeInDatabase('consent_records', ['registration_id' => $row['id'], 'statement_id' => $statement['id'], 'text' => $statement['text'], 'version' => 1, 'answer' => 1]);

        $this->assertInertia($this->withSession()->get('daftar/selesai'), 'Pendaftaran/DaftarSelesai', function (array $props): void {
            $this->assertSame(['Kelas Tahfidz', 'dibantu'], [$props['done']['className'], $props['done']['method']]);
            $this->assertContains(['name' => 'Kartu Keluarga', 'due' => 'registration'], $props['paperDocuments']);
            $this->assertFalse($props['testPending']);
        });
    }

    /**
     * @param (callable(array<string, mixed>): void)|null $check
     */
    private function assertClosed(string $reason, ?callable $check = null): void
    {
        $this->assertInertia($this->withSession()->get('daftar'), 'Pendaftaran/Daftar', function (array $props) use ($reason, $check): void {
            $this->assertSame($reason, $props['closed']['reason']);
            $this->assertSame('2027/2028', $props['academicYear']);
            $this->assertSame([], $props['classes']);
            $this->assertSame(site_url('jadwal'), $props['links']['schedule']);

            if ($reason !== 'no_wave') {
                $this->assertNull($props['closed']['nextWave']);
            }

            if ($check !== null) {
                $check($props['closed']);
            }
        });
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private function input(array $overrides = []): array
    {
        return $overrides + [
            'class_type_id'       => (string) $this->regularClassId(),
            'method'              => 'mandiri',
            'full_name'           => 'Ahmad Fauzi',
            'gender'              => 'L',
            'birth_place'         => 'Kudus',
            'birth_date'          => ((int) date('Y') - 12) . '-05-17',
            'nisn'                => '0123456789',
            'address'             => 'Jl. Contoh No. 1',
            'father_name'         => 'Budi Santoso',
            'mother_name'         => 'Siti Aminah',
            'has_guardian'        => '0',
            'contact_phone'       => '0812-3456-7890',
            'contact_phone_owner' => 'mother',
            'origin_school_id'    => '',
            'origin_school_name'  => 'SD Negeri 1 Kudus',
            'statements'          => $this->statementIds((int) ($overrides['class_type_id'] ?? $this->regularClassId())),
            'website'             => '',
        ];
    }

    /**
     * Ids of the statements shown for a class (null: those for every class).
     *
     * @return list<string>
     */
    private function statementIds(?int $classTypeId): array
    {
        $rows = $classTypeId === null
            ? model(ClassStatementModel::class, false)->where('class_type_id', null)->where('is_active', 1)->findAll()
            : model(ClassStatementModel::class, false)->forClass($classTypeId);

        return array_map('strval', array_column($rows, 'id'));
    }

    private function makeTahfidz(): int
    {
        $id = $this->makeClassType(2, 'Kelas Tahfidz', ['description' => 'Program hafalan Al-Qur\'an.']);
        model(ClassStatementModel::class, false)->insert(['class_type_id' => $id, 'code' => 'siap_mondok', 'text' => 'Saya siap dan bersedia untuk mondok.', 'is_required' => 1, 'sort_order' => 1]);

        return $id;
    }

    /**
     * Uploads the photo and the letter as drafts of this visitor's form.
     *
     * @return array{0: int, 1: int} document type ids
     */
    private function uploadRequired(): array
    {
        $foto   = (int) $this->type('foto')['id'];
        $letter = (int) $this->type('sk-aktif')['id'];
        $this->upload($foto, 'camera-rotated.jpg', 'foto.jpg')->assertStatus(200);
        $this->upload($letter, 'sample.pdf', 'surat.pdf')->assertStatus(200);
        $this->resetThrottle();

        return [$foto, $letter];
    }

    private function upload(int $typeId, string $fixture, string $name): TestResponse
    {
        $this->fakeUpload($fixture, $name);
        $result = $this->withSession()->post('daftar/berkas', ['document_type_id' => (string) $typeId]);
        $this->clearUpload();

        return $result;
    }

    private function resetThrottle(): void
    {
        $throttler = service('throttler');
        $throttler->remove('daftar-' . md5('0.0.0.0'));
        $throttler->remove('daftar-berkas-' . md5('0.0.0.0'));
    }
}
