<?php

declare(strict_types=1);

use CodeIgniter\I18n\Time;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Modules\Pendaftaran\Models\RegistrationWaveModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Pendaftaran\RegistrationFixtures;
use Tests\Support\ViewerAccounts;

/**
 * Pengaturan → Gelombang (React page Pendaftaran/Pengaturan/Gelombang, overhaul stage 4, D-121).
 *
 * @internal
 */
final class PengaturanGelombangTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use RegistrationFixtures;
    use ViewerAccounts;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        Time::setTestNow('2027-01-15 10:00:00', 'Asia/Jakarta');
    }

    protected function tearDown(): void
    {
        Time::setTestNow();
        parent::tearDown();
    }

    /**
     * @param array<string, string> $overrides
     *
     * @return array<string, string>
     */
    private function input(array $overrides = []): array
    {
        return $overrides + [
            'academic_year_id'         => (string) $this->currentYearId(),
            'number'                   => '2',
            'name'                     => '',
            'opens_at'                 => '2027-03-01T08:00',
            'closes_at'                => '2027-03-31T23:59',
            'announcement_at'          => '2027-04-10T09:00',
            'reregistration_starts_at' => '2027-04-11T08:00',
            'reregistration_ends_at'   => '2027-04-20T15:00',
            'test_schedule_pending'    => '1',
            'quota'                    => '80',
            'quota_mode'               => 'close',
            'online_quota'             => '',
            'description'              => 'Gelombang kedua.',
            'is_active'                => '1',
        ];
    }

    public function testPermissions(): void
    {
        $this->get('admin/pengaturan/gelombang')->assertRedirectTo(site_url('masuk'));

        $panitia = $this->makeStaff('panitia');
        $this->actingAs($panitia)->get('admin/pengaturan/gelombang')->assertRedirectTo(site_url('admin/akses-ditolak'));
        $this->actingAs($panitia)->post('admin/pengaturan/gelombang', $this->input())->assertRedirectTo(site_url('admin/akses-ditolak'));
        $this->actingAs($panitia)->post('admin/pengaturan/gelombang/1/hapus')->assertRedirectTo(site_url('admin/akses-ditolak'));
        $this->assertSame(0, model(RegistrationWaveModel::class, false)->countAllResults());

        $this->assertInertia($this->actingAs($this->viewer('atur3', ['pengaturan.pendaftaran']))->get('admin/pengaturan/gelombang'), 'Pendaftaran/Pengaturan/Gelombang');
    }

    public function testListsWavesOfTheChosenYearWithStatus(): void
    {
        $open = $this->makeWave(['number' => 1, 'name' => 'Gelombang 1', 'opens_at' => '2027-01-01 08:00:00', 'closes_at' => '2027-01-31 23:59:59', 'quota' => 100, 'quota_mode' => 'close']);
        $this->makeWave(['number' => 2, 'name' => 'Gelombang 2', 'opens_at' => '2027-02-01 08:00:00', 'closes_at' => '2027-02-28 23:59:59']);
        $this->makeRegistration(['wave_id' => $open]);
        $next = $this->makeAcademicYear('2028/2029');
        $this->makeWave(['academic_year_id' => $next, 'number' => 1, 'name' => 'Gelombang Depan', 'opens_at' => '2028-01-01 08:00:00', 'closes_at' => '2028-01-31 23:59:59']);
        $admin = $this->makeStaff('admin');

        $this->assertInertia($this->actingAs($admin)->get('admin/pengaturan/gelombang'), 'Pendaftaran/Pengaturan/Gelombang', function (array $props): void {
            $this->assertSame('2027/2028', $props['year']['code']);
            $this->assertSame(['Gelombang 1', 'Gelombang 2'], array_column($props['waves'], 'name'));
            [$first, $second] = $props['waves'];
            $this->assertSame('aktif', $first['status']);
            $this->assertSame('belum_dibuka', $second['status']);
            $this->assertSame(1, $first['registrations']);
            $this->assertFalse($first['deletable']);
            $this->assertTrue($second['deletable']);
            $this->assertSame('2027-01-01T08:00', $first['opens_at']);
            $this->assertSame('1 Januari 2027, 08.00 WIB', $first['opens_label']);
            $this->assertSame(3, $props['next_number']);
            $this->assertCount(2, $props['years']);
        });

        $this->assertInertia($this->actingAs($admin)->get('admin/pengaturan/gelombang?tahun=' . $next), 'Pendaftaran/Pengaturan/Gelombang', function (array $props): void {
            $this->assertSame('2028/2029', $props['year']['code']);
            $this->assertSame(['Gelombang Depan'], array_column($props['waves'], 'name'));
        });
    }

    public function testCreatesAWaveWithTimesInWib(): void
    {
        $result = $this->actingAs($this->makeStaff('admin'))->post('admin/pengaturan/gelombang', $this->input());
        $result->assertRedirectTo(site_url('admin/pengaturan/gelombang') . '?tahun=' . $this->currentYearId());
        $result->assertSessionHas('message');

        $this->seeInDatabase('registration_waves', [
            'academic_year_id'      => $this->currentYearId(), 'number' => 2, 'name' => 'Gelombang 2',
            'opens_at'              => '2027-03-01 08:00:00', 'closes_at' => '2027-03-31 23:59:59',
            'announcement_at'       => '2027-04-10 09:00:00', 'reregistration_ends_at' => '2027-04-20 15:00:59',
            'test_schedule_pending' => 1, 'quota' => 80, 'quota_mode' => 'close', 'online_quota' => null, 'is_active' => 1,
        ]);
        $this->seeInDatabase('audit_logs', ['event' => 'created', 'subject_type' => 'registration_waves']);
    }

    public function testServerRulesShowOnTheFields(): void
    {
        $admin = $this->makeStaff('admin');
        $this->makeWave(['number' => 1, 'name' => 'Gelombang 1', 'opens_at' => '2027-03-10 08:00:00', 'closes_at' => '2027-03-20 23:59:59']);

        $this->actingAs($admin)->post('admin/pengaturan/gelombang', $this->input(['number' => '1']));
        $errors = session('errors');
        $this->assertSame(lang('Pendaftaran.waveRules.numberTaken', [1]), $errors['number']);
        $this->assertSame(lang('Pendaftaran.waveRules.overlap', ['Gelombang 1']), $errors['opens_at']);

        $this->actingAs($admin)->post('admin/pengaturan/gelombang', $this->input(['number' => '12', 'opens_at' => '2027-05-01T08:00', 'closes_at' => '2027-04-01T08:00']));
        $errors = session('errors');
        $this->assertSame(lang('Pendaftaran.waveRules.number'), $errors['number']);

        $this->actingAs($admin)->post('admin/pengaturan/gelombang', $this->input(['opens_at' => '2027-05-01T08:00', 'closes_at' => '2027-04-01T08:00', 'reregistration_ends_at' => '2027-04-01T08:00']));
        $errors = session('errors');
        $this->assertSame(lang('Pendaftaran.waveRules.closesAfterOpens'), $errors['closes_at']);
        $this->assertSame(lang('Pendaftaran.waveRules.reregistrationOrder'), $errors['reregistration_ends_at']);

        $this->actingAs($admin)->post('admin/pengaturan/gelombang', $this->input(['opens_at' => 'besok', 'quota' => '', 'quota_mode' => 'close']));
        $errors = session('errors');
        $this->assertSame(lang('Pendaftaran.waveRules.time'), $errors['opens_at']);
        $this->assertSame(lang('Pendaftaran.waves.quotaNeeded'), $errors['quota']);

        $this->actingAs($admin)->post('admin/pengaturan/gelombang', $this->input(['quota_mode' => 'online_limit']));
        $this->assertSame(lang('Pendaftaran.waves.onlineQuotaNeeded'), session('errors')['online_quota']);

        $this->assertSame(1, model(RegistrationWaveModel::class, false)->countAllResults());
    }

    public function testUpdatesAWave(): void
    {
        $id = $this->makeWave(['number' => 1, 'name' => 'Gelombang 1', 'opens_at' => '2027-01-01 08:00:00', 'closes_at' => '2027-01-31 23:59:59']);

        $this->actingAs($this->makeStaff('admin'))->post('admin/pengaturan/gelombang/' . $id, $this->input([
            'number'     => '1', 'name' => 'Gelombang Awal', 'opens_at' => '2027-01-01T08:00', 'closes_at' => '2027-02-05T16:00',
            'quota_mode' => 'online_limit', 'online_quota' => '50', 'announcement_at' => '', 'test_schedule_pending' => '0',
        ]))->assertSessionHas('message');

        $this->seeInDatabase('registration_waves', ['id' => $id, 'name' => 'Gelombang Awal', 'closes_at' => '2027-02-05 16:00:59', 'quota_mode' => 'online_limit', 'online_quota' => 50, 'announcement_at' => null, 'test_schedule_pending' => 0]);
        $this->seeInDatabase('audit_logs', ['event' => 'updated', 'subject_type' => 'registration_waves', 'subject_id' => (string) $id]);
    }

    public function testDeletesOnlyWavesWithoutRegistrations(): void
    {
        $admin = $this->makeStaff('admin');
        $used  = $this->makeWave(['number' => 1, 'name' => 'Gelombang 1', 'opens_at' => '2027-01-01 08:00:00', 'closes_at' => '2027-01-31 23:59:59']);
        $free  = $this->makeWave(['number' => 2, 'name' => 'Gelombang 2', 'opens_at' => '2027-02-01 08:00:00', 'closes_at' => '2027-02-28 23:59:59']);
        $this->makeRegistration(['wave_id' => $used]);

        $this->actingAs($admin)->post('admin/pengaturan/gelombang/' . $used . '/hapus')->assertSessionHas('error', lang('Pendaftaran.waves.inUse', ['Gelombang 1', 1]));
        $this->actingAs($admin)->post('admin/pengaturan/gelombang/' . $free . '/hapus')->assertSessionHas('message');

        $this->dontSeeInDatabase('registration_waves', ['id' => $free]);
        $this->seeInDatabase('registration_waves', ['id' => $used]);
        $this->seeInDatabase('audit_logs', ['event' => 'purged', 'subject_type' => 'registration_waves', 'subject_id' => (string) $free]);
        $this->assertFalse(model(RegistrationWaveModel::class, false)->numberTaken($this->currentYearId(), 2), 'its number is free again');
    }
}
