<?php

declare(strict_types=1);

use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pendaftaran\Services\AdminChanges;
use Tests\Support\Database\FastDatabase;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * Changes from the registration detail page (overhaul stage 8): class and wave moves with a reason
 * (D-115, D-121), the registration status (note required to cancel), the delete with a reason, and the
 * AdminChanges props that decide which buttons a user sees (D-130 roles).
 *
 * @internal
 */
final class PendaftarChangesTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use RegistrationFixtures;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
    }

    public function testPermissions(): void
    {
        $row  = $this->makeRegistration();
        $base = 'admin/pendaftar/' . $row['id'] . '/';

        foreach (['kelas', 'gelombang', 'status', 'hapus'] as $action) {
            $this->post($base . $action, [])->assertRedirectTo(site_url('masuk'));
        }

        foreach (['pimpinan', 'bendahara'] as $group) {
            $user = $this->makeStaff($group);

            foreach (['kelas', 'gelombang', 'status', 'hapus'] as $action) {
                $this->actingAs($user)->post($base . $action, ['reason' => 'x'])->assertRedirectTo(site_url('admin/akses-ditolak'));
            }
        }

        $this->actingAs($this->makeStaff('panitia'))->post($base . 'hapus', ['reason' => 'Salah input'])->assertRedirectTo(site_url('admin/akses-ditolak'));
        $this->actingAs($this->makeStaff('panitia'))->post($base . 'status', ['status' => 'verified'])->assertRedirectTo(site_url('admin/pendaftar/' . $row['id']));
        $this->seeInDatabase('registrations', ['id' => $row['id'], 'status' => 'verified', 'deleted_at' => null]);
    }

    public function testClassChangeNeedsAReasonAndKeepsTheNumber(): void
    {
        $row     = $this->makeRegistration();
        $tahfidz = $this->makeClassType(2, 'Kelas Tahfidz');
        $staff   = $this->makeStaff('panitia');
        $url     = 'admin/pendaftar/' . $row['id'] . '/kelas';

        $this->actingAs($staff)->post($url, ['class_type_id' => (string) $tahfidz, 'reason' => ' '])->assertRedirectTo(site_url('admin/pendaftar/' . $row['id']));
        $this->assertSame(['reason' => lang('PendaftarForm.errors.reason')], $_SESSION['errors']);

        $this->actingAs($staff)->post($url, ['class_type_id' => (string) $row['class_type_id'], 'reason' => 'Sama'])->assertRedirectTo(site_url('admin/pendaftar/' . $row['id']));
        $this->assertSame(['class_type_id' => lang('PendaftarForm.errors.sameClass')], $_SESSION['errors']);
        $this->seeNumRecords(0, 'registration_history', ['area' => 'class']);

        $this->actingAs($staff)->post($url, ['class_type_id' => (string) $tahfidz, 'reason' => 'Orang tua memilih Tahfidz'])->assertRedirectTo(site_url('admin/pendaftar/' . $row['id']));
        $this->assertSame(lang('PendaftarForm.messages.classMoved', [$row['full_name'], 'Kelas Tahfidz']), $_SESSION['message']);

        $after = model(RegistrationModel::class, false)->find($row['id']);
        $this->assertSame($tahfidz, (int) $after['class_type_id']);
        $this->assertSame($row['registration_number'], $after['registration_number']);
        $this->assertSame(1, (int) $after['initial_class_code']);
        $this->seeInDatabase('registration_history', ['registration_id' => $row['id'], 'area' => 'class', 'from_value' => (string) $row['class_type_id'], 'to_value' => (string) $tahfidz, 'reason' => 'Orang tua memilih Tahfidz', 'changed_by' => $staff->id]);
        $this->seeInDatabase('audit_logs', ['event' => 'updated', 'subject_type' => 'registrations', 'subject_id' => (string) $row['id']]);
    }

    public function testWaveChangeOnlyWithinTheYear(): void
    {
        $first  = $this->makeWave();
        $second = $this->makeWave(['opens_at' => '2099-01-01 00:00:00', 'closes_at' => '2099-02-01 23:59:59']);
        $row    = $this->makeRegistration(['wave_id' => $first]);
        $other  = $this->makeWave(['academic_year_id' => $this->makeAcademicYear('2028/2029'), 'number' => 1]);
        $staff  = $this->makeStaff('admin');
        $url    = 'admin/pendaftar/' . $row['id'] . '/gelombang';

        $this->actingAs($staff)->post($url, ['wave_id' => (string) $other, 'reason' => 'Coba'])->assertRedirectTo(site_url('admin/pendaftar/' . $row['id']));
        $this->assertSame(['wave_id' => lang('PendaftarForm.errors.wave')], $_SESSION['errors']);

        $this->actingAs($staff)->post($url, ['wave_id' => (string) $second, 'reason' => ''])->assertRedirectTo(site_url('admin/pendaftar/' . $row['id']));
        $this->assertSame(['reason' => lang('PendaftarForm.errors.reason')], $_SESSION['errors']);

        $this->actingAs($staff)->post($url, ['wave_id' => (string) $second, 'reason' => str_repeat('a', 256)]);
        $this->assertSame(['reason' => lang('PendaftarForm.errors.reasonLong')], $_SESSION['errors']);
        $this->seeNumRecords(0, 'registration_history', ['area' => 'wave']);

        $this->actingAs($staff)->post($url, ['wave_id' => (string) $second, 'reason' => 'Ikut tes gelombang 2']);
        $after = model(RegistrationModel::class, false)->find($row['id']);
        $this->assertSame($second, (int) $after['wave_id']);
        $this->assertSame($row['registration_number'], $after['registration_number']);
        $this->seeInDatabase('registration_history', ['registration_id' => $row['id'], 'area' => 'wave', 'from_value' => (string) $first, 'to_value' => (string) $second, 'reason' => 'Ikut tes gelombang 2']);
        $this->assertStringContainsString('Gelombang 2', $_SESSION['message']);
    }

    public function testStatusChangeAndCancelNote(): void
    {
        $row   = $this->makeRegistration();
        $staff = $this->makeStaff('panitia');
        $url   = 'admin/pendaftar/' . $row['id'] . '/status';

        $this->actingAs($staff)->post($url, ['status' => 'unknown']);
        $this->assertSame(['status' => lang('PendaftarForm.errors.status')], $_SESSION['errors']);

        $this->actingAs($staff)->post($url, ['status' => 'cancelled', 'note' => '']);
        $this->assertSame(['note' => lang('PendaftarForm.errors.cancelNote')], $_SESSION['errors']);
        $this->seeInDatabase('registrations', ['id' => $row['id'], 'status' => 'registered']);

        $this->actingAs($staff)->post($url, ['status' => 'cancelled', 'note' => 'Pindah ke sekolah lain'])->assertRedirectTo(site_url('admin/pendaftar/' . $row['id']));
        $this->assertSame(lang('PendaftarForm.messages.status', [$row['full_name'], 'Dibatalkan']), $_SESSION['message']);
        $this->seeInDatabase('registration_history', ['registration_id' => $row['id'], 'area' => 'status', 'from_value' => 'registered', 'to_value' => 'cancelled', 'reason' => 'Pindah ke sekolah lain', 'changed_by' => $staff->id]);

        // A cancelled registration can go back to "Terdaftar".
        $this->actingAs($staff)->post($url, ['status' => 'registered']);
        $this->seeInDatabase('registrations', ['id' => $row['id'], 'status' => 'registered']);
        $this->seeInDatabase('registration_history', ['registration_id' => $row['id'], 'area' => 'status', 'from_value' => 'cancelled', 'to_value' => 'registered']);

        $this->actingAs($staff)->post($url, ['status' => 'registered']);
        $this->assertSame(lang('PendaftarForm.messages.unchanged'), $_SESSION['message']);
    }

    public function testDeleteNeedsAReasonAndIsAudited(): void
    {
        $row   = $this->makeRegistration();
        $admin = $this->makeStaff('admin');
        $url   = 'admin/pendaftar/' . $row['id'] . '/hapus';

        $this->actingAs($admin)->post($url, ['reason' => ''])->assertRedirectTo(site_url('admin/pendaftar/' . $row['id']));
        $this->assertSame(['reason' => lang('PendaftarForm.errors.reason')], $_SESSION['errors']);
        $this->seeInDatabase('registrations', ['id' => $row['id'], 'deleted_at' => null]);

        $this->actingAs($admin)->post($url, ['reason' => 'Data dobel, sudah daftar online'])->assertRedirectTo(site_url('admin/pendaftar'));
        $this->assertSame(lang('PendaftarForm.messages.deleted', [$row['full_name'], $row['registration_number']]), $_SESSION['message']);

        $this->assertNull(model(RegistrationModel::class, false)->find($row['id']), 'soft deleted');
        $this->assertNotNull(model(RegistrationModel::class, false)->withDeleted()->find($row['id']));
        $audit = db_connect()->table('audit_logs')->where('event', 'registration_deleted')->get()->getRowArray();
        $this->assertSame((string) $row['id'], $audit['subject_id']);
        $this->assertSame(['reason' => 'Data dobel, sudah daftar online'], json_decode($audit['new_values'], true));
        $this->assertSame((int) $admin->id, (int) $audit['user_id']);

        // Gone: every action answers "not found".
        $this->actingAs($admin)->post($url, ['reason' => 'Lagi'])->assertRedirectTo(site_url('admin/pendaftar'));
        $this->assertSame(lang('PendaftarForm.messages.notFound'), $_SESSION['error']);
    }

    public function testPropsPerPermission(): void
    {
        $first   = $this->makeWave(['name' => 'Gelombang 1']);
        $second  = $this->makeWave(['name' => 'Gelombang 2', 'opens_at' => '2099-01-01 00:00:00', 'closes_at' => '2099-02-01 23:59:59']);
        $row     = $this->makeRegistration(['wave_id' => $first]);
        $id      = (int) $row['id'];
        $regular = (string) $this->regularClassId();

        $admin = AdminChanges::props($row, $this->makeStaff('admin'));
        $this->assertSame(site_url('admin/pendaftar/' . $id . '/ubah'), $admin['editUrl']);
        $this->assertSame(site_url('admin/pendaftar/' . $id . '/hapus'), $admin['deleteAction']);
        $this->assertSame(site_url('admin/pendaftar/' . $id . '/status'), $admin['statusChange']['action']);
        $this->assertSame('registered', $admin['statusChange']['current']);
        $this->assertSame([
            ['value' => 'registered', 'label' => 'Terdaftar'],
            ['value' => 'verified', 'label' => 'Sudah diperiksa'],
            ['value' => 'cancelled', 'label' => 'Dibatalkan'],
        ], $admin['statusChange']['options']);
        $this->assertSame(['action' => site_url('admin/pendaftar/' . $id . '/gelombang'), 'current' => (string) $first, 'options' => [
            ['value' => (string) $first, 'label' => 'Gelombang 1 (Dibuka)'],
            ['value' => (string) $second, 'label' => 'Gelombang 2 (Belum dibuka)'],
        ]], $admin['waveChange']);
        $this->assertNull($admin['classChange'], 'only one class: nowhere to move');

        $tahfidz = $this->makeClassType(2, 'Kelas Tahfidz');
        $panitia = AdminChanges::props($row, $this->makeStaff('panitia'));
        $this->assertNotNull($panitia['editUrl']);
        $this->assertNull($panitia['deleteAction'], 'panitia may not delete');
        $this->assertSame([['value' => $regular, 'label' => 'Kelas Reguler'], ['value' => (string) $tahfidz, 'label' => 'Kelas Tahfidz']], $panitia['classChange']['options']);
        $this->assertSame($regular, $panitia['classChange']['current']);

        $empty = ['editUrl' => null, 'classChange' => null, 'waveChange' => null, 'statusChange' => null, 'deleteAction' => null];
        $this->assertSame($empty, AdminChanges::props($row, $this->makeStaff('pimpinan')));
        $this->assertSame($empty, AdminChanges::props($row, $this->makeStaff('bendahara')));

        // A switched-off current class still names itself; cancelled registrations keep every action.
        model(RegistrationModel::class, false)->update($id, ['status' => 'cancelled']);
        db_connect()->table('class_types')->where('id', (int) $regular)->update(['is_active' => 0]);
        $props = AdminChanges::props(model(RegistrationModel::class, false)->withStudent($id), $this->makeStaff('admin'));
        $this->assertSame('cancelled', $props['statusChange']['current']);
        $this->assertSame([$regular, (string) $tahfidz], array_column($props['classChange']['options'], 'value'));

        model(RegistrationModel::class, false)->delete($id);
        $this->assertSame($empty, AdminChanges::props(model(RegistrationModel::class, false)->withStudent($id, true), $this->makeStaff('admin')));
    }
}
