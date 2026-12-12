<?php

declare(strict_types=1);

use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Modules\Tes\Services\Scheduler;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Tes\TesFixtures;

/**
 * Riwayat Jadwal (React page Tes/RiwayatJadwal, overhaul stage 9, FR-TEST-04): who, when, from → to and why,
 * with search, kind filter and a date range.
 *
 * @internal
 */
final class TesRiwayatJadwalTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use TesFixtures;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        $this->resetServices();
        service('routes')->loadRoutes();
    }

    /**
     * @param array<string, mixed> $props
     *
     * @return list<string>
     */
    private static function names(array $props): array
    {
        return array_column(array_column($props['changes']['data'], 'applicant'), 'name');
    }

    public function testPermissions(): void
    {
        $this->get('admin/tes/riwayat-jadwal')->assertRedirectTo(site_url('masuk'));
        $this->actingAs($this->makeStaff('pimpinan'))->get('admin/tes/riwayat-jadwal')->assertRedirectTo(site_url('admin/akses-ditolak'));

        foreach (['admin', 'panitia', 'petugas_tes'] as $role) {
            $this->assertInertia($this->actingAs($this->makeStaff($role))->get('admin/tes/riwayat-jadwal'), 'Tes/RiwayatJadwal', function (array $props) use ($role): void {
                $this->assertSame('Riwayat Jadwal', $props['title'], $role);
                $this->assertSame(['Dasbor', 'Tes', 'Riwayat Jadwal'], array_column($props['breadcrumbs'], 'label'));
                $this->assertSame([], $props['changes']['data']);
                $this->assertSame(['allocated', 'assigned', 'moved', 'removed'], array_column($props['kinds'], 'value'));
            });
        }
    }

    public function testShowsWhoFromToAndWhyWithFilters(): void
    {
        $staff = $this->makeStaff('panitia');
        $this->makeSession(['room_id' => $this->makeRoom(['name' => 'Ruang Mawar'])]);
        $to = $this->makeSession(['test_date' => '2027-06-13', 'room_id' => $this->makeRoom(['name' => 'Ruang Melati'])]);
        $a  = $this->makeApplicant(['full_name' => 'Dewi Sartika']);
        $this->makeApplicant(['full_name' => 'Eko Prasetyo']);
        (new Scheduler())->allocate(['from_date' => '2027-06-01']);
        (new Scheduler())->move((int) $a['id'], $to, (int) $staff->id, 'Ada acara keluarga');

        $this->assertInertia($this->actingAs($staff)->get('admin/tes/riwayat-jadwal'), 'Tes/RiwayatJadwal', function (array $props) use ($a): void {
            $this->assertSame(3, $props['changes']['meta']['total']);
            $moved = $props['changes']['data'][0];
            $this->assertSame('moved', $moved['kind']);
            $this->assertSame('Dipindah jadwal', $moved['kindLabel']);
            $this->assertSame('Dewi Sartika', $moved['applicant']['name']);
            $this->assertSame(site_url('admin/pendaftar/' . $a['id']), $moved['applicant']['url']);
            $this->assertStringContainsString('Ruang Mawar', $moved['from']);
            $this->assertStringContainsString('Ruang Melati', $moved['to']);
            $this->assertSame('Ada acara keluarga', $moved['reason']);
            $this->assertSame('Petugas panitia', $moved['by']);

            $allocated = $props['changes']['data'][2];
            $this->assertSame('allocated', $allocated['kind']);
            $this->assertNull($allocated['from']);
            $this->assertNull($allocated['reason']);
            $this->assertSame('Sistem', $allocated['by']);
        });

        $this->assertInertia($this->actingAs($staff)->get('admin/tes/riwayat-jadwal?filter[jenis]=moved'), 'Tes/RiwayatJadwal', function (array $props): void {
            $this->assertSame(['Dewi Sartika'], self::names($props));
        });
        $this->assertInertia($this->actingAs($staff)->get('admin/tes/riwayat-jadwal?q=Eko'), 'Tes/RiwayatJadwal', function (array $props): void {
            $this->assertSame(['Eko Prasetyo'], self::names($props));
        });
        $this->assertInertia($this->actingAs($staff)->get('admin/tes/riwayat-jadwal?dari=2030-01-01'), 'Tes/RiwayatJadwal', function (array $props): void {
            $this->assertSame([], $props['changes']['data']);
            $this->assertSame(['dari' => '2030-01-01', 'sampai' => ''], $props['range']);
        });
        $this->assertInertia($this->actingAs($staff)->get('admin/tes/riwayat-jadwal?sampai=' . date('Y-m-d') . '&dari=kemarin'), 'Tes/RiwayatJadwal', function (array $props): void {
            $this->assertSame(3, $props['changes']['meta']['total']);
            $this->assertSame(['dari' => '', 'sampai' => date('Y-m-d')], $props['range']);
        });
        $this->assertInertia($this->actingAs($staff)->get('admin/tes/riwayat-jadwal?sort=waktu'), 'Tes/RiwayatJadwal', function (array $props): void {
            $this->assertSame('allocated', $props['changes']['data'][0]['kind']);
        });
    }

    public function testPetugasTesSeesNoRegistrationLink(): void
    {
        $session = $this->makeSession();
        $a       = $this->makeApplicant();
        (new Scheduler())->assign((int) $a['id'], $session, (int) $this->makeStaff('admin')->id);

        $this->assertInertia($this->actingAs($this->makeStaff('petugas_tes'))->get('admin/tes/riwayat-jadwal'), 'Tes/RiwayatJadwal', function (array $props) use ($a): void {
            $row = $props['changes']['data'][0];
            $this->assertNull($row['applicant']['url']);
            $this->assertSame(site_url('admin/pendaftar/' . $a['id'] . '/tes'), $row['applicant']['schedule']);
            $this->assertSame('Petugas admin', $row['by']);
        });
    }
}
