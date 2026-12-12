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
 * One applicant's test seat (React page Tes/JadwalPendaftar, overhaul stage 9): give, move and remove a seat
 * through Services\Scheduler (logged and audited), the over-quota tick for tes.atur only, refusals for
 * cancelled and deleted registrations, and the applicant's change history.
 *
 * @internal
 */
final class TesJadwalPendaftarTest extends CIUnitTestCase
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

    private static function url(array $applicant, string $action = ''): string
    {
        return 'admin/pendaftar/' . $applicant['id'] . '/tes' . ($action === '' ? '' : '/' . $action);
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function seat(array $applicant): ?array
    {
        return db_connect()->table('test_assignments')->where('registration_id', $applicant['id'])->get()->getRowArray();
    }

    private static function audits(string $event): int
    {
        return db_connect()->table('audit_logs')->where('event', $event)->countAllResults();
    }

    public function testPermissions(): void
    {
        $applicant = $this->makeApplicant();
        $session   = $this->makeSession();

        $actions = ['', 'beri', 'pindah', 'keluarkan'];
        $send    = fn (string $action) => $action === ''
            ? $this->get(self::url($applicant))
            : $this->post(self::url($applicant, $action), ['session_id' => (string) $session, 'reason' => 'Alasan cukup']);

        foreach ($actions as $action) {
            $send($action)->assertRedirectTo(site_url('masuk'));
        }

        $this->actingAs($this->makeStaff('pimpinan'));

        foreach ($actions as $action) {
            $send($action)->assertRedirectTo(site_url('admin/akses-ditolak'));
        }
        $this->assertNull(self::seat($applicant));

        foreach (['admin', 'panitia', 'petugas_tes'] as $role) {
            $this->assertInertia($this->actingAs($this->makeStaff($role))->get(self::url($applicant)), 'Tes/JadwalPendaftar', function (array $props) use ($applicant, $role): void {
                $this->assertSame('Beri Jadwal Tes', $props['title'], $role);
                $this->assertSame(['Dasbor', 'Tes', 'Peserta Tes', 'PMB-2027-0001'], array_column($props['breadcrumbs'], 'label'));
                $this->assertSame($role === 'admin', $props['canOverQuota'], $role);
                $this->assertSame($role === 'petugas_tes' ? null : site_url('admin/pendaftar/' . $applicant['id']), $props['links']['detail'], $role);
            });
        }
    }

    public function testPageWithoutASeat(): void
    {
        $applicant = $this->makeApplicant(['full_name' => 'Budi Santoso']);
        $open      = $this->makeSession(['quota' => 2, 'label' => 'Sesi Pagi']);
        $full      = $this->makeSession(['quota' => 1, 'test_date' => '2027-06-13']);
        $this->makeAssignment((int) $this->makeApplicant()['id'], $full);
        $this->makeSession(['test_date' => '2020-01-04']);

        $this->assertInertia($this->actingAs($this->makeStaff('panitia'))->get(self::url($applicant)), 'Tes/JadwalPendaftar', function (array $props) use ($applicant, $open, $full): void {
            $this->assertSame('Budi Santoso', $props['registration']['name']);
            $this->assertFalse($props['registration']['cancelled']);
            $this->assertNull($props['seat']);
            $this->assertNull($props['notice']);
            // Past sessions are not offered for a first seat.
            $this->assertSame([(string) $open, (string) $full], array_column($props['choices'], 'value'));
            $this->assertSame([2, 0], array_column($props['choices'], 'free'));
            $this->assertSame('Sesi Pagi', $props['choices'][0]['sessionLabel']);
            $this->assertSame(Scheduler::MIN_REASON, $props['minReason']);
            $this->assertSame(site_url(self::url($applicant, 'beri')), $props['actions']['assign']);
            $this->assertNull($props['actions']['move']);
            $this->assertNull($props['actions']['remove']);
            $this->assertSame([], $props['history']);
        });
    }

    public function testGiveASeat(): void
    {
        $applicant = $this->makeApplicant(['full_name' => 'Budi Santoso']);
        $session   = $this->makeSession();
        $panitia   = $this->makeStaff('panitia');

        $this->actingAs($panitia)->post(self::url($applicant, 'beri'), ['session_id' => ''])
            ->assertSessionHas('errors', ['session_id' => lang('TesPenjadwalan.err.sessionRequired')]);
        $this->assertNull(self::seat($applicant));

        $result = $this->actingAs($panitia)->post(self::url($applicant, 'beri'), ['session_id' => (string) $session, 'reason' => 'Daftar susulan']);

        $result->assertRedirectTo(site_url(self::url($applicant)));
        $result->assertSessionHas('message');
        $this->assertStringContainsString('Jadwal tes Budi Santoso sudah disimpan', (string) session('message'));
        $this->assertSame((string) $session, (string) self::seat($applicant)['session_id']);
        $this->assertSame(1, self::audits('test_assigned'));
        $this->assertSame('scheduled', model(RegistrationModel::class, false)->find($applicant['id'])['test_status']);

        $this->assertInertia($this->actingAs($panitia)->get(self::url($applicant)), 'Tes/JadwalPendaftar', function (array $props) use ($applicant): void {
            $this->assertSame('Jadwal Tes Pendaftar', $props['title']);
            $this->assertSame(1, $props['seat']['number']);
            $this->assertSame('pending', $props['seat']['attendance']);
            $this->assertNull($props['actions']['assign']);
            $this->assertSame(site_url(self::url($applicant, 'pindah')), $props['actions']['move']);
            $this->assertSame(site_url(self::url($applicant, 'keluarkan')), $props['actions']['remove']);
            $this->assertSame('assigned', $props['history'][0]['kind']);
            $this->assertSame('Daftar susulan', $props['history'][0]['reason']);
        });
    }

    public function testAFullSessionNeedsTesAturAndTheTick(): void
    {
        $applicant = $this->makeApplicant();
        $full      = $this->makeSession(['quota' => 1]);
        $this->makeAssignment((int) $this->makeApplicant()['id'], $full);

        // Panitia cannot overrule the quota, even with the tick.
        $this->actingAs($this->makeStaff('panitia'))->post(self::url($applicant, 'beri'), ['session_id' => (string) $full, 'over_quota' => '1'])
            ->assertSessionHas('errors', ['session_id' => lang('TesPenjadwalan.err.sessionFull')]);
        $this->assertNull(self::seat($applicant));

        $admin = $this->makeStaff('admin');
        $this->actingAs($admin)->post(self::url($applicant, 'beri'), ['session_id' => (string) $full])
            ->assertSessionHas('errors', ['session_id' => lang('TesPenjadwalan.err.sessionFull')]);
        $this->actingAs($admin)->post(self::url($applicant, 'beri'), ['session_id' => (string) $full, 'over_quota' => '1'])
            ->assertSessionHas('message');
        $this->assertSame((string) $full, (string) self::seat($applicant)['session_id']);
        $this->assertSame(1, self::audits('test_assigned'));
    }

    public function testMoveNeedsAReasonAndIsAudited(): void
    {
        $applicant = $this->makeApplicant();
        $from      = $this->makeSession(['room_id' => $this->makeRoom(['name' => 'Ruang Mawar'])]);
        $to        = $this->makeSession(['test_date' => '2027-06-13', 'room_id' => $this->makeRoom(['name' => 'Ruang Melati'])]);
        $panitia   = $this->makeStaff('panitia');
        (new Scheduler())->assign((int) $applicant['id'], $from, (int) $panitia->id);

        $this->assertInertia($this->actingAs($panitia)->get(self::url($applicant)), 'Tes/JadwalPendaftar', function (array $props) use ($to): void {
            $this->assertStringContainsString('Ruang Mawar', $props['seat']['label']);
            // The current session is not offered again.
            $this->assertSame([(string) $to], array_column($props['choices'], 'value'));
        });

        $this->actingAs($panitia)->post(self::url($applicant, 'pindah'), ['session_id' => (string) $to, 'reason' => 'ok'])
            ->assertSessionHas('errors', ['reason' => lang('TesPenjadwalan.err.reason', [Scheduler::MIN_REASON])]);
        $this->assertSame((string) $from, (string) self::seat($applicant)['session_id']);

        $result = $this->actingAs($panitia)->post(self::url($applicant, 'pindah'), ['session_id' => (string) $to, 'reason' => 'Sakit, minta hari lain']);
        $result->assertSessionHas('message');
        $this->assertStringContainsString('Ruang Melati', (string) session('message'));
        $seat = self::seat($applicant);
        $this->assertSame([(string) $to, 'rescheduled'], [(string) $seat['session_id'], $seat['status']]);
        $this->assertSame(1, self::audits('test_moved'));
        $change = db_connect()->table('test_schedule_changes')->where('kind', 'moved')->get()->getRowArray();
        $this->assertSame(['Sakit, minta hari lain', (string) $panitia->id], [$change['reason'], (string) $change['changed_by']]);

        $this->actingAs($panitia)->post(self::url($applicant, 'pindah'), ['session_id' => (string) $to, 'reason' => 'Salah pilih sesi'])
            ->assertSessionHas('errors', ['session_id' => lang('TesPenjadwalan.err.sameSession')]);
    }

    public function testRemoveNeedsAReasonAndIsRefusedOncePresent(): void
    {
        $applicant = $this->makeApplicant(['full_name' => 'Budi Santoso']);
        $present   = $this->makeApplicant();
        $session   = $this->makeSession();
        $staff     = $this->makeStaff('petugas_tes');
        (new Scheduler())->assign((int) $applicant['id'], $session, (int) $staff->id);
        (new Scheduler())->assign((int) $present['id'], $session, (int) $staff->id);
        db_connect()->table('test_assignments')->where('registration_id', $present['id'])->update(['status' => 'present']);

        $this->actingAs($staff)->post(self::url($applicant, 'keluarkan'), ['reason' => ''])
            ->assertSessionHas('errors', ['reason' => lang('TesPenjadwalan.err.reason', [Scheduler::MIN_REASON])]);
        $this->assertNotNull(self::seat($applicant));

        $this->actingAs($staff)->post(self::url($applicant, 'keluarkan'), ['reason' => 'Mengundurkan diri'])
            ->assertSessionHas('message', lang('TesPenjadwalan.removed', ['Budi Santoso']));
        $this->assertNull(self::seat($applicant));
        $this->assertSame(1, self::audits('test_removed'));
        $this->assertSame('unscheduled', model(RegistrationModel::class, false)->find($applicant['id'])['test_status']);

        $this->assertInertia($this->actingAs($staff)->get(self::url($present)), 'Tes/JadwalPendaftar', function (array $props): void {
            $this->assertNull($props['actions']['remove']);
            $this->assertSame(lang('TesPenjadwalan.err.alreadyPresent'), $props['removeNote']);
        });
        $this->actingAs($staff)->post(self::url($present, 'keluarkan'), ['reason' => 'Mengundurkan diri'])
            ->assertSessionHas('error', lang('TesPenjadwalan.err.alreadyPresent'));
        $this->assertNotNull(self::seat($present));
    }

    public function testCancelledAndDeletedRegistrationsAreRefused(): void
    {
        $session   = $this->makeSession();
        $cancelled = $this->makeApplicant();
        (new Scheduler())->assign((int) $cancelled['id'], $session, (int) $this->makeStaff('admin')->id);
        model(RegistrationModel::class, false)->update($cancelled['id'], ['status' => 'cancelled']);
        $panitia = $this->makeStaff('panitia');

        $this->assertInertia($this->actingAs($panitia)->get(self::url($cancelled)), 'Tes/JadwalPendaftar', function (array $props): void {
            $this->assertTrue($props['registration']['cancelled']);
            $this->assertNull($props['seat']);
            $this->assertSame([], $props['choices']);
            $this->assertSame(lang('TesPenjadwalan.cancelledNote'), $props['notice']);
            $this->assertSame(['assign' => null, 'move' => null, 'remove' => null], $props['actions']);
        });

        foreach (['beri', 'pindah', 'keluarkan'] as $action) {
            $this->actingAs($panitia)->post(self::url($cancelled, $action), ['session_id' => (string) $session, 'reason' => 'Coba ubah jadwal'])
                ->assertSessionHas('error', lang('TesPenjadwalan.err.applicantCancelled'));
        }
        $this->assertNotNull(self::seat($cancelled));

        $deleted = $this->makeApplicant();
        model(RegistrationModel::class, false)->delete($deleted['id']);

        foreach ([999_999, $deleted['id']] as $id) {
            $this->actingAs($panitia)->get("admin/pendaftar/{$id}/tes")->assertStatus(404);
            $this->actingAs($panitia)->post("admin/pendaftar/{$id}/tes/beri", ['session_id' => (string) $session])->assertStatus(404);
        }
    }

    public function testMoveIntoThePastOnlyForTesAtur(): void
    {
        $applicant = $this->makeApplicant();
        $current   = $this->makeSession();
        $past      = $this->makeSession(['test_date' => '2020-01-04']);
        (new Scheduler())->assign((int) $applicant['id'], $current, (int) $this->makeStaff('admin')->id);

        $this->assertInertia($this->actingAs($this->makeStaff('panitia'))->get(self::url($applicant)), 'Tes/JadwalPendaftar', function (array $props): void {
            $this->assertSame([], $props['choices']);
        });
        $this->actingAs($this->makeStaff('panitia'))->post(self::url($applicant, 'pindah'), ['session_id' => (string) $past, 'reason' => 'Ikut tes susulan'])
            ->assertSessionHas('errors', ['session_id' => lang('TesPenjadwalan.err.past')]);

        $admin = $this->makeStaff('admin');
        $this->assertInertia($this->actingAs($admin)->get(self::url($applicant)), 'Tes/JadwalPendaftar', function (array $props) use ($past): void {
            $this->assertSame([(string) $past], array_column($props['choices'], 'value'));
            $this->assertTrue($props['choices'][0]['past']);
        });
        $this->actingAs($admin)->post(self::url($applicant, 'pindah'), ['session_id' => (string) $past, 'reason' => 'Ikut tes susulan'])
            ->assertSessionHas('message');
        $this->assertSame((string) $past, (string) self::seat($applicant)['session_id']);
    }
}
