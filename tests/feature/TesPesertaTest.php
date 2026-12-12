<?php

declare(strict_types=1);

use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Tes\Services\Scheduler;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Tes\TesFixtures;

/**
 * Peserta Tes (React page Tes/Peserta, overhaul stage 9): seated applicants of the current year with search,
 * filters and sorting, the "Belum dapat jadwal" list, and the links each role may follow.
 *
 * @internal
 */
final class TesPesertaTest extends CIUnitTestCase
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
        return array_column($props['participants']['data'], 'name');
    }

    public function testPermissions(): void
    {
        $this->get('admin/tes/peserta')->assertRedirectTo(site_url('masuk'));

        foreach (['pimpinan', 'bendahara'] as $role) {
            $this->actingAs($this->makeStaff($role))->get('admin/tes/peserta')->assertRedirectTo(site_url('admin/akses-ditolak'));
        }

        foreach (['admin', 'panitia', 'petugas_tes'] as $role) {
            $this->assertInertia($this->actingAs($this->makeStaff($role))->get('admin/tes/peserta'), 'Tes/Peserta', function (array $props) use ($role): void {
                $this->assertSame('Peserta Tes', $props['title'], $role);
                $this->assertSame(['Dasbor', 'Tes', 'Peserta Tes'], array_column($props['breadcrumbs'], 'label'));
                $this->assertSame([], $props['participants']['data']);
                $this->assertSame($role === 'admin' ? site_url('admin/tes/penjadwalan') : null, $props['links']['allocation'], $role);
            });
        }
    }

    public function testListsSeatedApplicantsWithTheirSeat(): void
    {
        $room    = $this->makeRoom(['name' => 'Ruang Mawar']);
        $morning = $this->makeSession(['room_id' => $room, 'label' => 'Sesi Pagi', 'quota' => 1]);
        $later   = $this->makeSession(['test_date' => '2027-06-13', 'quota' => 5]);
        $first   = $this->makeApplicant(['full_name' => 'Budi Santoso']);
        $second  = $this->makeApplicant(['full_name' => 'Citra Lestari']);
        $waiting = $this->makeApplicant(['full_name' => 'Dewi Anggraini']);
        (new Scheduler())->allocate(['from_date' => '2027-06-01']);
        $cancelled = $this->makeApplicant(['full_name' => 'Eko Batal']);
        $this->makeAssignment((int) $cancelled['id'], $later);
        model(RegistrationModel::class, false)->update($cancelled['id'], ['status' => 'cancelled']);
        db_connect()->table('test_assignments')->where('registration_id', $second['id'])->update(['status' => 'present']);

        $panitia = $this->makeStaff('panitia');

        $this->assertInertia($this->actingAs($panitia)->get('admin/tes/peserta'), 'Tes/Peserta', function (array $props) use ($first, $morning): void {
            // Sorted by schedule: the morning session of 12 June first; cancelled and seatless left out.
            $this->assertSame(['Budi Santoso', 'Citra Lestari', 'Dewi Anggraini'], self::names($props));
            $row = $props['participants']['data'][0];
            $this->assertSame((int) $first['id'], $row['id']);
            $this->assertSame('PMB-2027-0001', $row['number']);
            $this->assertSame('Sesi Pagi', $row['seat']['sessionLabel']);
            $this->assertSame('Ruang Mawar', $row['seat']['room']);
            $this->assertSame(1, $row['seat']['number']);
            $this->assertSame('pending', $row['seat']['attendance']);
            $this->assertStringContainsString('12 Juni 2027', $row['seat']['day']);
            $this->assertSame(site_url('admin/pendaftar/' . $first['id']), $row['links']['detail']);
            $this->assertSame(site_url('admin/pendaftar/' . $first['id'] . '/tes'), $row['links']['schedule']);
            $this->assertContains((string) $morning, array_column($props['filters']['sessions'], 'value'));
            $this->assertSame(['2027-06-12', '2027-06-13'], array_column($props['filters']['dates'], 'value'));
        });

        $this->assertInertia($this->actingAs($panitia)->get('admin/tes/peserta?filter[kehadiran]=present'), 'Tes/Peserta', function (array $props): void {
            $this->assertSame(['Citra Lestari'], self::names($props));
        });
        $this->assertInertia($this->actingAs($panitia)->get('admin/tes/peserta?filter[sesi]=' . $morning), 'Tes/Peserta', function (array $props): void {
            $this->assertSame(['Budi Santoso'], self::names($props));
        });
        $this->assertInertia($this->actingAs($panitia)->get('admin/tes/peserta?filter[tanggal]=2027-06-13'), 'Tes/Peserta', function (array $props): void {
            $this->assertSame(['Citra Lestari', 'Dewi Anggraini'], self::names($props));
        });
        $this->assertInertia($this->actingAs($panitia)->get('admin/tes/peserta?q=Citra'), 'Tes/Peserta', function (array $props): void {
            $this->assertSame(['Citra Lestari'], self::names($props));
        });
        $this->assertInertia($this->actingAs($panitia)->get('admin/tes/peserta?sort=-nama'), 'Tes/Peserta', function (array $props): void {
            $this->assertSame(['Dewi Anggraini', 'Citra Lestari', 'Budi Santoso'], self::names($props));
        });
        $this->assertNotEmpty($waiting);
    }

    public function testWithoutSeatFilterListsApplicantsToSchedule(): void
    {
        $session = $this->makeSession(['quota' => 1]);
        $seated  = $this->makeApplicant(['full_name' => 'Budi Santoso']);
        $this->makeAssignment((int) $seated['id'], $session);
        $this->makeApplicant(['full_name' => 'Citra Lestari']);
        $this->makeApplicant(['full_name' => 'Eko Batal', 'status' => 'cancelled']);
        $old = $this->makeAcademicYear('2025/2026');
        $this->makeApplicant(['full_name' => 'Fajar Lama', 'wave_id' => $this->makeWave(['academic_year_id' => $old])]);

        $petugas = $this->makeStaff('petugas_tes');

        $this->assertInertia($this->actingAs($petugas)->get('admin/tes/peserta?filter[jadwal]=belum'), 'Tes/Peserta', function (array $props): void {
            $this->assertSame(['Citra Lestari'], self::names($props));
            $row = $props['participants']['data'][0];
            $this->assertNull($row['seat']);
            // Petugas Tes may not open the registration page (no pendaftar.view), only the schedule page.
            $this->assertNull($row['links']['detail']);
            $this->assertStringEndsWith('/tes', $row['links']['schedule']);
        });

        $this->assertInertia($this->actingAs($petugas)->get('admin/tes/peserta?filter[jadwal]=semua&sort=nama'), 'Tes/Peserta', function (array $props): void {
            $this->assertSame(['Budi Santoso', 'Citra Lestari'], self::names($props));
        });
    }
}
