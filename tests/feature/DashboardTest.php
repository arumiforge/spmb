<?php

declare(strict_types=1);

use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pendaftaran\Services\RegistrationService;
use Modules\Pendaftaran\Services\RegistrationStats;
use Modules\Tes\Models\TestRoomModel;
use Modules\Tes\Models\TestSessionModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Pendaftaran\PendaftaranFixtures;
use Tests\Support\ViewerAccounts;

/**
 * Dashboard home (React page App/Dashboard, overhaul stage 8): registration counts per wave, class and
 * status area, the upload queue, today's test sessions and the setup checklist, each by permission.
 *
 * @internal
 */
final class DashboardTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use PendaftaranFixtures;
    use ViewerAccounts;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resetVisitor();
    }

    protected function tearDown(): void
    {
        $this->forgetPendaftaranSettings();
        $this->resetVisitor();
        parent::tearDown();
    }

    public function testEmptyDashboard(): void
    {
        $this->assertInertia($this->actingAs($this->makeUser('panitia'))->get('admin'), 'App/Dashboard', function (array $props): void {
            $this->assertSame(0, $props['registrations']['total']);
            $this->assertSame(['waiting' => 0, 'url' => site_url('admin/berkas')], $props['queue']);
            $this->assertNull($props['setup'], 'panitia sets nothing up');
            $this->assertSame(['Panitia'], $props['roles']);
            $this->assertSame('Pendaftar per gelombang', $props['t']['Dasbor']['waves']);
        });
    }

    public function testCountsAndPermissions(): void
    {
        $wave = $this->makeWave(['name' => 'Gelombang Satu', 'quota' => 10]);
        $a    = $this->makeRegistration(['wave_id' => $wave, 'method' => 'mandiri']);
        $this->makeRegistration(['wave_id' => $wave, 'method' => 'dibantu', 'channel' => 'admin']);
        $c = $this->makeRegistration(['wave_id' => $wave, 'method' => 'dibantu', 'channel' => 'admin']);
        (new RegistrationService())->changeStatus((int) $c['id'], 'cancelled');
        db_connect()->table('registrations')->where('id', $a['id'])->update(['document_status' => 'complete']);

        $stats = (new RegistrationStats())->summary();
        $this->assertSame(2, $stats['total']);
        $this->assertSame(2, $stats['today']);
        $this->assertSame(1, $stats['online'], 'mandiri');
        $this->assertSame(1, $stats['offline'], 'dibantu');
        $this->assertSame(1, $stats['complete']);
        $this->assertSame([['name' => 'Gelombang Satu', 'starts_on' => date('Y-m-d', strtotime('-10 days')), 'ends_on' => date('Y-m-d', strtotime('+10 days')), 'quota' => 10, 'count' => 2]], $stats['waves']);
        $this->assertSame(0, $stats['noWave']);

        $breakdown = (new RegistrationStats())->breakdown();
        $this->assertSame(['registered' => 2, 'verified' => 0, 'cancelled' => 1], $breakdown['status'], 'cancelled ones are counted in their own area');
        $this->assertSame(1, $breakdown['documents']['complete']);
        $this->assertSame(2, array_sum(array_column($breakdown['classes'], 'count')));

        $page = $this->actingAs($this->viewer('lihat'))->get('admin');
        $this->assertInertia($page, 'App/Dashboard', function (array $props) use ($wave): void {
            $data = $props['registrations'];
            $this->assertSame(2, $data['total']);
            $this->assertSame('Gelombang Satu', $data['waves'][0]['name']);
            $this->assertSame(10, $data['waves'][0]['quota']);
            $this->assertSame(2, $data['waves'][0]['count']);
            $this->assertSame(site_url('admin/pendaftar') . '?filter%5Bgelombang%5D=' . $wave, $data['waves'][0]['url']);
            $this->assertSame(site_url('admin/pendaftar') . '?filter%5Bberkas%5D=complete', $data['links']['complete']);
            $this->assertNull($data['links']['create'], 'view only');
            $this->assertSame(['status', 'documents', 'test'], array_column($data['areas'], 'key'));
            $this->assertNull($props['queue'], 'no pendaftar.verifikasi');
            $this->assertNull($props['sessions'], 'no test permission');
        });
    }

    public function testEachRoleGetsItsOwnHome(): void
    {
        // Petugas Tes: today's sessions, no registration counts.
        $room    = (int) model(TestRoomModel::class, false)->insert(['name' => 'Ruang Tes', 'capacity' => 20, 'location' => 'Gedung A', 'sort_order' => 1, 'is_active' => 1]);
        $yearId  = model(AcademicYearModel::class, false)->currentId();
        $session = (int) model(TestSessionModel::class, false)->insert([
            'academic_year_id' => $yearId, 'wave_id' => null, 'test_date' => date('Y-m-d'), 'starts_at' => '07:30:00',
            'ends_at'          => '09:00:00', 'room_id' => $room, 'quota' => 20, 'label' => 'Sesi pagi', 'is_active' => 1,
        ]);

        $this->assertInertia($this->actingAs($this->makeUser('petugas_tes'))->get('admin'), 'App/Dashboard', function (array $props) use ($session): void {
            $this->assertNull($props['registrations']);
            $this->assertNull($props['queue']);
            $this->assertSame($session, $props['sessions']['items'][0]['id']);
            $this->assertSame('07:30–09:00', $props['sessions']['items'][0]['time']);
            $this->assertSame(site_url('admin/tes/kehadiran/sesi/' . $session), $props['sessions']['items'][0]['url']);
            $this->assertNull($props['sessions']['url'], 'no tes.atur');
        });

        // Pimpinan: counts (read only), no queue, no setup.
        $this->assertInertia($this->actingAs($this->makeUser('pimpinan'))->get('admin'), 'App/Dashboard', function (array $props): void {
            $this->assertNotNull($props['registrations']);
            $this->assertNull($props['registrations']['links']['create']);
            $this->assertNull($props['queue']);
            $this->assertNull($props['setup']);
        });

        // Admin Sekolah: everything, including the backup form link and the setup checklist.
        $this->assertInertia($this->actingAs($this->makeUser('admin'))->get('admin'), 'App/Dashboard', function (array $props): void {
            $this->assertSame(site_url('admin/pendaftar/tambah'), $props['registrations']['links']['create']);
            $this->assertNotNull($props['queue']);
            $this->assertNotNull($props['sessions']);
            $this->assertNotEmpty($props['setup']['steps']);
        });

        // Petugas Perlengkapan: only the greeting, account and guide for now.
        $this->assertInertia($this->actingAs($this->makeUser('petugas_perlengkapan'))->get('admin'), 'App/Dashboard', function (array $props): void {
            $this->assertNull($props['registrations']);
            $this->assertNull($props['queue']);
            $this->assertNull($props['sessions']);
            $this->assertNull($props['setup']);
        });
    }

    public function testGuestsAndUsersWithoutTheDashboardAreTurnedAway(): void
    {
        $this->get('admin')->assertRedirectTo(site_url('masuk'));
        $this->get('admin/baru')->assertStatus(404);
    }
}
