<?php

declare(strict_types=1);

use CodeIgniter\I18n\Time;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Modules\Pendaftaran\Controllers\Admin\PendaftarForm;
use Modules\Pendaftaran\Models\ClassStatementModel;
use Modules\Pendaftaran\Models\GuardianModel;
use Modules\Pendaftaran\Models\RegistrationModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * The staff backup form (D-119) at admin/pendaftar/tambah and the corrections at admin/pendaftar/<id>/ubah
 * (overhaul stage 8): props, staff-only fields, statements confirmed for the parents, the wave choice,
 * the duplicate warning, the one-time private link and the audited, number-keeping update.
 *
 * @internal
 */
final class PendaftarFormTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use RegistrationFixtures;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        setting('Pendaftaran.numberFormat', '{YY}{G}{K}{NNN}');
    }

    protected function tearDown(): void
    {
        foreach (['numberFormat', 'formFields', 'onlineOpen'] as $key) {
            setting()->forget('Pendaftaran.' . $key);
        }

        parent::tearDown();
    }

    public function testPermissions(): void
    {
        $this->makeWave();
        $row = $this->makeRegistration();

        $this->get('admin/pendaftar/tambah')->assertRedirectTo(site_url('masuk'));
        $this->get('admin/pendaftar/' . $row['id'] . '/ubah')->assertRedirectTo(site_url('masuk'));

        foreach (['pimpinan', 'bendahara'] as $group) {
            $user = $this->makeStaff($group);
            $this->actingAs($user)->get('admin/pendaftar/tambah')->assertRedirectTo(site_url('admin/akses-ditolak'));
            $this->actingAs($user)->post('admin/pendaftar/tambah', $this->input())->assertRedirectTo(site_url('admin/akses-ditolak'));
            $this->actingAs($user)->get('admin/pendaftar/' . $row['id'] . '/ubah')->assertRedirectTo(site_url('admin/akses-ditolak'));
            $this->actingAs($user)->post('admin/pendaftar/' . $row['id'] . '/ubah', [])->assertRedirectTo(site_url('admin/akses-ditolak'));
        }

        foreach (['admin', 'panitia'] as $group) {
            $user = $this->makeStaff($group);
            $this->assertInertia($this->actingAs($user)->get('admin/pendaftar/tambah'), 'Pendaftaran/Admin/Form');
            $this->assertInertia($this->actingAs($user)->get('admin/pendaftar/' . $row['id'] . '/ubah'), 'Pendaftaran/Admin/Form');
        }

        $this->seeNumRecords(1, 'registrations', []);
    }

    public function testBackupFormProps(): void
    {
        $tahfidz = $this->makeTahfidz();
        $closed  = $this->makeWave(['name' => 'Gelombang 1', 'opens_at' => Time::now()->subDays(30)->toDateTimeString(), 'closes_at' => Time::now()->subDays(20)->toDateTimeString()]);
        $open    = $this->makeWave(['name' => 'Gelombang 2']);
        setting('Pendaftaran.formFields', ['kk_number' => 'staff', 'religion' => 'hidden', 'nik' => 'required']);

        $this->assertInertia($this->actingAs($this->makeStaff('panitia'))->get('admin/pendaftar/tambah'), 'Pendaftaran/Admin/Form', function (array $props) use ($tahfidz, $closed, $open): void {
            $this->assertSame('create', $props['mode']);
            $this->assertNull($props['registration']);
            $this->assertSame('Formulir Cadangan', $props['title']);
            $this->assertSame(['Dasbor', 'Pendaftar', 'Formulir cadangan'], array_column($props['breadcrumbs'], 'label'));

            $this->assertSame('staff', $props['fields']['kk_number'], 'staff-only fields are on the staff form');
            $this->assertSame('required', $props['fields']['nik']);
            $this->assertArrayNotHasKey('religion', $props['fields']);

            $this->assertSame(['Kelas Reguler', 'Kelas Tahfidz'], array_column($props['classes'], 'name'));
            $this->assertSame(['data_benar', 'siap_mondok'], array_column($props['statements'], 'code'));
            $this->assertSame([null, $tahfidz], array_column($props['statements'], 'classTypeId'));

            $this->assertSame([$closed, $open], array_column($props['waves'], 'id'));
            $this->assertSame('Gelombang 1 (Selesai)', $props['waves'][0]['label']);
            $this->assertSame('Gelombang 2 (Dibuka)', $props['waves'][1]['label']);

            $this->assertSame((string) $open, $props['values']['wave_id'], 'the wave open now by default');
            $this->assertSame('dibantu', $props['values']['method']);
            $this->assertSame('', $props['values']['class_type_id'], 'two classes: none chosen yet');
            $this->assertSame('', $props['values']['kk_number']);
            $this->assertSame(site_url('admin/pendaftar/tambah'), $props['links']['save']);
            $this->assertSame(site_url('daftar'), $props['links']['publicForm']);
            $this->assertSame('Formulir Cadangan', $props['t']['PendaftarForm']['createTitle']);
            $this->assertArrayHasKey('fields', $props['t']['Daftar']);
        });
    }

    public function testNoWaveSendsBackToTheList(): void
    {
        $this->actingAs($this->makeStaff('admin'))->get('admin/pendaftar/tambah')->assertRedirectTo(site_url('admin/pendaftar'));
        $this->assertSame(lang('PendaftarForm.noWave'), $_SESSION['error']);
    }

    public function testCreateInAClosedWaveWithStaffOnlyFields(): void
    {
        $closed = $this->makeWave(['name' => 'Gelombang 1', 'opens_at' => Time::now()->subDays(30)->toDateTimeString(), 'closes_at' => Time::now()->subDays(20)->toDateTimeString()]);
        $this->makeWave(['name' => 'Gelombang 2']);
        setting('Pendaftaran.formFields', ['kk_number' => 'staff']);
        $staff = $this->makeStaff('panitia');

        $result = $this->actingAs($staff)->post('admin/pendaftar/tambah', $this->input([
            'wave_id'    => (string) $closed,
            'kk_number'  => '3319.0101.0101.0001',
            'notes'      => 'Datang setelah gelombang 1 ditutup.',
            'method'     => 'mandiri',
            'statements' => $this->statementIds($this->regularClassId()),
        ]));

        $row = model(RegistrationModel::class, false)->withStudent((int) model(RegistrationModel::class, false)->first()['id']);
        $result->assertRedirectTo(site_url('admin/pendaftar/' . $row['id']));

        $this->assertSame('2711001', $row['registration_number'], 'number from the chosen wave 1');
        $this->assertSame($closed, (int) $row['wave_id']);
        $this->assertSame(['mandiri', 'admin'], [$row['method'], $row['channel']]);
        $this->assertSame((int) $staff->id, (int) $row['created_by']);
        $this->assertSame('3319010101010001', $row['kk_number']);
        $this->assertSame('Datang setelah gelombang 1 ditutup.', $row['notes']);
        $this->assertSame(['father', 'mother'], array_keys(model(GuardianModel::class, false)->forStudent((int) $row['student_id'])));
        $this->seeInDatabase('consent_records', ['registration_id' => $row['id'], 'statement_code' => 'data_benar', 'answer' => 1]);
        $this->seeInDatabase('audit_logs', ['event' => 'registration_created', 'subject_id' => (string) $row['id']]);

        $this->assertSame(lang('PendaftarForm.messages.created', ['Ahmad Fauzi', '2711001']), $_SESSION['message']);
        $this->assertArrayNotHasKey('warning', $_SESSION);

        $link = $_SESSION[PendaftarForm::NEW_LINK_KEY];
        $this->assertSame((int) $row['id'], $link['id']);
        $this->assertMatchesRegularExpression('/\A[A-Za-z0-9_-]{43}\z/', $link['token']);
        $this->assertSame(hash('sha256', $link['token']), $row['access_token_hash']);
    }

    public function testRequiredStatementsMustBeConfirmed(): void
    {
        $tahfidz = $this->makeTahfidz();
        $this->makeWave();
        $panitia = $this->makeStaff('panitia');

        $this->actingAs($panitia)->post('admin/pendaftar/tambah', $this->input([
            'class_type_id' => (string) $tahfidz,
            'statements'    => $this->statementIds($this->regularClassId()),
        ]))->assertRedirectTo(site_url('admin/pendaftar/tambah'));
        $this->assertSame(['statements' => lang('PendaftarForm.errors.statements')], $_SESSION['errors']);
        $this->seeNumRecords(0, 'registrations', []);
        $this->dontSeeInDatabase('registration_counters', ['last_number >' => 0]);

        $this->actingAs($panitia)->post('admin/pendaftar/tambah', $this->input([
            'class_type_id' => (string) $tahfidz,
            'statements'    => $this->statementIds($tahfidz),
        ]));
        $this->assertSame('2712001', model(RegistrationModel::class, false)->first()['registration_number']);
    }

    public function testValidationErrors(): void
    {
        $this->makeWave();
        $otherYear = $this->makeAcademicYear('2028/2029');
        $foreign   = $this->makeWave(['academic_year_id' => $otherYear, 'number' => 1]);

        $this->actingAs($this->makeStaff('admin'))->post('admin/pendaftar/tambah', $this->input([
            'full_name'     => '',
            'nisn'          => '123',
            'wave_id'       => (string) $foreign,
            'class_type_id' => '',
            'method'        => 'x',
            'notes'         => str_repeat('a', 1001),
        ]))->assertRedirectTo(site_url('admin/pendaftar/tambah'));

        $errors = $_SESSION['errors'];
        $this->assertSame('Nama lengkap wajib diisi.', $errors['full_name']);
        $this->assertSame('NISN harus 10 angka.', $errors['nisn']);
        $this->assertSame(lang('PendaftarForm.errors.wave'), $errors['wave_id']);
        $this->assertSame(lang('Daftar.class.required'), $errors['class_type_id']);
        $this->assertSame(lang('Daftar.method.required'), $errors['method']);
        $this->assertSame(lang('PendaftarForm.errors.notesLong'), $errors['notes']);
        $this->seeNumRecords(0, 'registrations', []);
    }

    public function testDuplicateWarning(): void
    {
        $wave = $this->makeWave();
        $this->makeRegistration(['wave_id' => $wave, 'nisn' => '0123456789']);

        $this->actingAs($this->makeStaff('admin'))->post('admin/pendaftar/tambah', $this->input());

        $this->assertSame(lang('PendaftarForm.messages.duplicate'), $_SESSION['warning']);
        $this->seeInDatabase('registrations', ['channel' => 'admin', 'possible_duplicate' => 1]);
    }

    public function testSequenceFullIsAFriendlyError(): void
    {
        setting('Pendaftaran.numberFormat', '{YY}{G}{K}{N}');
        $this->makeWave();
        $admin = $this->makeStaff('admin');

        for ($i = 0; $i < 9; $i++) {
            $this->actingAs($admin)->post('admin/pendaftar/tambah', $this->input(['nisn' => sprintf('%010d', 100 + $i), 'full_name' => 'Anak Ke ' . str_repeat('a', $i + 1)]));
        }

        $this->seeNumRecords(9, 'registrations', []);
        $this->actingAs($admin)->post('admin/pendaftar/tambah', $this->input(['nisn' => '0000000999', 'full_name' => 'Anak Terakhir']))
            ->assertRedirectTo(site_url('admin/pendaftar/tambah'));
        $this->assertSame(lang('Pendaftaran.numberFull', [9]), $_SESSION['error']);
        $this->seeNumRecords(9, 'registrations', []);
    }

    public function testEditIsPrefilledAndUpdateIsAuditedWithTheSameNumber(): void
    {
        setting('Pendaftaran.formFields', ['kk_number' => 'staff']);
        $this->makeWave();
        $admin = $this->makeStaff('admin');
        $this->actingAs($admin)->post('admin/pendaftar/tambah', $this->input(['has_guardian' => '1', 'guardian_name' => 'Nenek Aminah', 'guardian_relation' => 'Nenek', 'notes' => 'Catatan awal']));
        $row = model(RegistrationModel::class, false)->withStudent((int) model(RegistrationModel::class, false)->first()['id']);

        $this->assertInertia($this->actingAs($admin)->get('admin/pendaftar/' . $row['id'] . '/ubah'), 'Pendaftaran/Admin/Form', function (array $props) use ($row): void {
            $this->assertSame('edit', $props['mode']);
            $this->assertSame(['id' => (int) $row['id'], 'number' => '2711001', 'name' => 'Ahmad Fauzi', 'className' => 'Kelas Reguler', 'waveName' => 'Gelombang 1'], $props['registration']);
            $values = $props['values'];
            $this->assertSame('Ahmad Fauzi', $values['full_name']);
            $this->assertSame('Budi Santoso', $values['father_name']);
            $this->assertSame('Nenek Aminah', $values['guardian_name']);
            $this->assertSame('Nenek', $values['guardian_relation']);
            $this->assertSame('1', $values['has_guardian']);
            $this->assertSame('081234567890', $values['contact_phone']);
            $this->assertSame('dibantu', $values['method']);
            $this->assertSame('Catatan awal', $values['notes']);
            $this->assertArrayHasKey('kk_number', $values);
            $this->assertSame([], $props['classes'], 'class and wave are changed elsewhere');
            $this->assertSame([], $props['waves']);
            $this->assertSame(site_url('admin/pendaftar/' . $row['id'] . '/ubah'), $props['links']['save']);
            $this->assertSame(['Dasbor', 'Pendaftar', '2711001', 'Ubah data'], array_column($props['breadcrumbs'], 'label'));
        });

        $result = $this->actingAs($admin)->post('admin/pendaftar/' . $row['id'] . '/ubah', $this->input([
            'full_name'     => 'Ahmad Fauzan',
            'kk_number'     => '3319010101010001',
            'father_name'   => '',
            'has_guardian'  => '0',
            'notes'         => '',
            'class_type_id' => '999',
        ]));
        $result->assertRedirectTo(site_url('admin/pendaftar/' . $row['id']));
        $this->assertSame(lang('PendaftarForm.messages.updated', ['Ahmad Fauzan']), $_SESSION['message']);

        $after = model(RegistrationModel::class, false)->withStudent((int) $row['id']);
        $this->assertSame('2711001', $after['registration_number'], 'the number never changes (D-117)');
        $this->assertSame('Ahmad Fauzan', $after['full_name']);
        $this->assertSame('3319010101010001', $after['kk_number']);
        $this->assertNull($after['notes']);
        $this->assertSame((int) $row['class_type_id'], (int) $after['class_type_id']);
        $guardians = model(GuardianModel::class, false)->forStudent((int) $row['student_id']);
        $this->assertSame(['father', 'mother'], array_keys($guardians), 'no guardian any more');
        $this->assertNull($guardians['father']['name'], 'emptied fields are cleared');

        $this->seeInDatabase('audit_logs', ['event' => 'updated', 'subject_type' => 'students', 'subject_id' => (string) $row['student_id']]);
        $this->seeInDatabase('audit_logs', ['event' => 'updated', 'subject_type' => 'registrations', 'subject_id' => (string) $row['id']]);
    }

    public function testUpdateValidationAndUnknownRegistration(): void
    {
        $this->makeWave();
        $row   = $this->makeRegistration();
        $admin = $this->makeStaff('admin');

        $this->actingAs($admin)->post('admin/pendaftar/' . $row['id'] . '/ubah', $this->input(['birth_date' => '2030-01-01']))
            ->assertRedirectTo(site_url('admin/pendaftar/' . $row['id'] . '/ubah'));
        $this->assertSame(lang('Daftar.errors.birthDate'), $_SESSION['errors']['birth_date']);
        $this->assertArrayNotHasKey('class_type_id', $_SESSION['errors']);
        $this->assertArrayNotHasKey('statements', $_SESSION['errors']);

        $this->actingAs($admin)->get('admin/pendaftar/99999/ubah')->assertRedirectTo(site_url('admin/pendaftar'));
        $this->assertSame(lang('PendaftarForm.messages.notFound'), $_SESSION['error']);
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
            'wave_id'             => (string) $this->firstWave(),
            'method'              => 'dibantu',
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
            'statements'          => $this->statementIds($this->regularClassId()),
            'notes'               => '',
        ];
    }

    private function firstWave(): int
    {
        return (int) (db_connect()->table('registration_waves')->select('id')->where('academic_year_id', $this->currentYearId())->orderBy('number')->get(1)->getRow()->id ?? 0);
    }

    /**
     * @return list<string>
     */
    private function statementIds(int $classTypeId): array
    {
        return array_map('strval', array_column(model(ClassStatementModel::class, false)->forClass($classTypeId), 'id'));
    }

    private function makeTahfidz(): int
    {
        $id = $this->makeClassType(2, 'Kelas Tahfidz');
        model(ClassStatementModel::class, false)->insert(['class_type_id' => $id, 'code' => 'siap_mondok', 'text' => 'Saya siap dan bersedia untuk mondok.', 'is_required' => 1, 'sort_order' => 1]);

        return $id;
    }
}
