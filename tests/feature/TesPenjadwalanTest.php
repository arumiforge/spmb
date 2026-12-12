<?php

declare(strict_types=1);

use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Tes\TesFixtures;

/**
 * Penjadwalan Otomatis (React page Tes/Penjadwalan, overhaul stage 9): counts, the dry-run preview and the
 * run after confirmation (FR-TEST-02, D-060), only for tes.atur.
 *
 * @internal
 */
final class TesPenjadwalanTest extends CIUnitTestCase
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

    public function testOnlyStaffWithTesAturMayUseIt(): void
    {
        $this->get('admin/tes/penjadwalan')->assertRedirectTo(site_url('masuk'));
        $this->post('admin/tes/penjadwalan', ['mulai' => '2027-06-01'])->assertRedirectTo(site_url('masuk'));

        foreach (['panitia', 'petugas_tes'] as $role) {
            $user = $this->makeStaff($role);
            $this->actingAs($user)->get('admin/tes/penjadwalan')->assertRedirectTo(site_url('admin/akses-ditolak'));
            $this->actingAs($user)->post('admin/tes/penjadwalan', ['mulai' => '2027-06-01'])->assertRedirectTo(site_url('admin/akses-ditolak'));
        }

        $this->assertInertia($this->actingAs($this->makeStaff('admin'))->get('admin/tes/penjadwalan'), 'Tes/Penjadwalan', function (array $props): void {
            $this->assertSame('Penjadwalan Otomatis', $props['title']);
            $this->assertSame(['Dasbor', 'Tes', 'Penjadwalan Otomatis'], array_column($props['breadcrumbs'], 'label'));
            $this->assertNull($props['preview']);
            $this->assertSame(site_url('admin/tes/penjadwalan'), $props['links']['run']);
        });
        $this->assertSame(0, db_connect()->table('test_assignments')->countAllResults());
    }

    public function testCountsAndOptions(): void
    {
        $wave = $this->makeWave(['name' => 'Gelombang Khusus']);
        $this->makeSession(['quota' => 3]);
        $this->makeApplicant();
        $this->makeApplicant();
        $this->makeApplicant(['wave_id' => $wave]);
        $this->makeApplicant(['status' => 'cancelled']);

        $admin = $this->makeStaff('admin');

        $this->assertInertia($this->actingAs($admin)->get('admin/tes/penjadwalan?mulai=2027-06-01'), 'Tes/Penjadwalan', function (array $props) use ($wave): void {
            $this->assertSame(['wave' => '', 'from' => '2027-06-01', 'dateError' => null], $props['options']);
            $this->assertSame(3, $props['summary']['waiting']);
            $this->assertSame(3, $props['summary']['freeSeats']);
            $this->assertSame(1, $props['summary']['openSessions']);
            $this->assertContains(['label' => 'Gelombang Khusus', 'count' => 1], $props['perWave']);
            $this->assertContains(['value' => (string) $wave, 'label' => 'Gelombang Khusus'], $props['waves']);
            $this->assertStringContainsString('Yang dijadwalkan: pendaftar berstatus', $props['eligibleNote']);
            $this->assertArrayHasKey('TesPenjadwalan', $props['t']);
        });

        $this->assertInertia($this->actingAs($admin)->get('admin/tes/penjadwalan?gelombang=' . $wave), 'Tes/Penjadwalan', function (array $props) use ($wave): void {
            $this->assertSame((string) $wave, $props['options']['wave']);
            $this->assertSame(1, $props['summary']['waiting']);
        });

        $this->assertInertia($this->actingAs($admin)->get('admin/tes/penjadwalan?mulai=12/06/2027&lihat=1'), 'Tes/Penjadwalan', function (array $props): void {
            $this->assertSame(lang('TesPenjadwalan.err.dateInvalid'), $props['options']['dateError']);
            $this->assertNull($props['preview']);
        });
    }

    public function testPreviewShowsThePlanWithoutSaving(): void
    {
        $this->makeSession(['quota' => 1, 'label' => 'Sesi Pagi']);
        $this->makeApplicant();
        $this->makeApplicant();

        $result = $this->actingAs($this->makeStaff('admin'))->get('admin/tes/penjadwalan?lihat=1&mulai=2027-06-01');

        $this->assertInertia($result, 'Tes/Penjadwalan', function (array $props): void {
            $preview = $props['preview'];
            $this->assertSame([1, 1, 2], [$preview['placed'], $preview['unplaced'], $preview['eligible']]);
            $this->assertSame(['PMB-2027-0002'], $preview['unplacedNumbers']);
            $this->assertSame('Sesi Pagi', $preview['sessions'][0]['sessionLabel']);
            $this->assertSame(['PMB-2027-0001', 'PMB-2027-0001', 1], [$preview['sessions'][0]['first'], $preview['sessions'][0]['last'], $preview['sessions'][0]['count']]);
            $this->assertStringContainsString('12 Juni 2027', $preview['sessions'][0]['label']);
            $this->assertSame(['', '2027-06-01'], [$preview['wave'], $preview['from']]);
            $this->assertSame('Semua gelombang · Mulai tanggal 1 Juni 2027', $preview['summary']);
        });
        $this->assertSame(0, db_connect()->table('test_assignments')->countAllResults());
        $this->assertSame(0, db_connect()->table('audit_logs')->where('event', 'test_allocated')->countAllResults());
    }

    public function testRunPlacesReportsAndIsAudited(): void
    {
        $this->makeSession(['quota' => 5]);
        $this->makeApplicant();
        $this->makeApplicant();
        $admin = $this->makeStaff('admin');

        $result = $this->actingAs($admin)->post('admin/tes/penjadwalan', ['gelombang' => '', 'mulai' => '2027-06-01']);

        $result->assertRedirectTo(site_url('admin/tes/penjadwalan'));
        $result->assertSessionHas('message', '2 pendaftar berhasil dijadwalkan.');
        $this->assertSame(2, db_connect()->table('test_assignments')->countAllResults());
        $this->assertSame(2, db_connect()->table('registrations')->where('test_status', 'scheduled')->countAllResults());
        $audit = db_connect()->table('audit_logs')->where('event', 'test_allocated')->get()->getResultArray();
        $this->assertCount(1, $audit);
        $this->assertSame((string) $admin->id, (string) $audit[0]['user_id']);

        $again = $this->post('admin/tes/penjadwalan', ['gelombang' => '', 'mulai' => '2027-06-01']);
        $again->assertSessionHas('warning', lang('TesPenjadwalan.allocNothing'));
    }

    public function testRunWarnsWhenSeatsRunOut(): void
    {
        $this->makeSession(['quota' => 1]);
        $this->makeApplicant();
        $this->makeApplicant();

        $result = $this->actingAs($this->makeStaff('admin'))->post('admin/tes/penjadwalan', ['mulai' => '2027-06-01']);

        $result->assertSessionHas('warning', lang('TesPenjadwalan.allocDoneUnplaced', [1, 1]));
        $this->assertSame(1, db_connect()->table('test_assignments')->countAllResults());
    }

    public function testRunRefusesABadDate(): void
    {
        $this->makeSession();
        $this->makeApplicant();

        $result = $this->actingAs($this->makeStaff('admin'))->post('admin/tes/penjadwalan', ['mulai' => '12/06/2027']);

        $result->assertSessionHas('error', lang('TesPenjadwalan.err.dateInvalid'));
        $this->assertSame(0, db_connect()->table('test_assignments')->countAllResults());
    }
}
