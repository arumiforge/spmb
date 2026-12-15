<?php

declare(strict_types=1);

use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;
use Modules\Tes\Models\TestComponentModel;
use Modules\Tes\Models\TestResultModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Tes\TesFixtures;

/**
 * Persetujuan Nilai pages (overhaul stage 12, D-123): the session list with counts and filters, one session's
 * read-only roster, approve / announce / reopen / committee note through the routes, and the roles (D-130:
 * nilai.setujui is Admin Sekolah and Super Admin only).
 *
 * @internal
 */
final class TesNilaiPersetujuanTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use TesFixtures;

    protected $namespace;
    protected $refresh             = true;
    private int $componentSequence = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fresh();
    }

    protected function tearDown(): void
    {
        $this->fresh();
        parent::tearDown();
    }

    private function fresh(): void
    {
        $_SESSION = [];
        Services::resetSingle('auth');
    }

    private function staff(string $group): User
    {
        $user = $this->makeStaff($group);
        $user->activate();

        return $user;
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function component(array $overrides = []): int
    {
        $this->componentSequence++;

        return (int) model(TestComponentModel::class, false)->insert($overrides + [
            'academic_year_id' => $this->currentYearId(),
            'code'             => 'k' . $this->componentSequence,
            'name'             => 'Komponen ' . $this->componentSequence,
            'kind'             => 'score',
            'min_score'        => 0,
            'max_score'        => 100,
            'weight'           => 1,
            'sort_order'       => $this->componentSequence,
            'is_active'        => 1,
        ]);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function score(int $registrationId, int $componentId, array $overrides = []): int
    {
        return (int) model(TestResultModel::class, false)->insert($overrides + [
            'registration_id' => $registrationId,
            'component_id'    => $componentId,
            'score'           => 80,
            'status'          => 'draft',
            'version'         => 1,
        ]);
    }

    private function resultStatus(int $resultId): string
    {
        return (string) model(TestResultModel::class, false)->find($resultId)['status'];
    }

    /**
     * A session with three seated children and two components: Budi complete (drafts), Citra one value missing,
     * Dewi complete and already approved.
     *
     * @return array{session: int, budi: array<string, mixed>, citra: array<string, mixed>, dewi: array<string, mixed>, results: array<string, int>}
     */
    private function scenario(): array
    {
        $session = $this->makeSession(['label' => 'Sesi Pagi']);
        $a       = $this->component(['name' => 'Akademik', 'weight' => 2]);
        $b       = $this->component(['name' => 'Tahfidz', 'weight' => 1]);
        $budi    = $this->makeApplicant(['full_name' => 'Budi Santoso', 'name_key' => 'budi santoso']);
        $citra   = $this->makeApplicant(['full_name' => 'Citra Lestari', 'name_key' => 'citra lestari']);
        $dewi    = $this->makeApplicant(['full_name' => 'Dewi Anggraini', 'name_key' => 'dewi anggraini']);

        foreach ([$budi, $citra, $dewi] as $i => $row) {
            $this->makeAssignment((int) $row['id'], $session, ['seat_number' => $i + 1]);
        }

        return [
            'session' => $session,
            'budi'    => $budi,
            'citra'   => $citra,
            'dewi'    => $dewi,
            'results' => [
                'budiA'  => $this->score((int) $budi['id'], $a, ['score' => 90, 'note' => 'Teliti sekali']),
                'budiB'  => $this->score((int) $budi['id'], $b, ['score' => 70]),
                'citraA' => $this->score((int) $citra['id'], $a, ['score' => 60]),
                'dewiA'  => $this->score((int) $dewi['id'], $a, ['score' => 85, 'status' => 'approved', 'version' => 2]),
                'dewiB'  => $this->score((int) $dewi['id'], $b, ['score' => 75, 'status' => 'approved', 'version' => 2]),
            ],
        ];
    }

    public function testRolesAndGuests(): void
    {
        $session = $this->makeSession();
        $routes  = [
            ['get', 'admin/tes/nilai/persetujuan'],
            ['get', 'admin/tes/nilai/persetujuan/sesi/' . $session],
            ['post', 'admin/tes/nilai/persetujuan/sesi/' . $session . '/setujui'],
            ['post', 'admin/tes/nilai/persetujuan/sesi/' . $session . '/umumkan'],
            ['post', 'admin/tes/nilai/persetujuan/sesi/' . $session . '/buka'],
            ['post', 'admin/tes/nilai/persetujuan/sesi/' . $session . '/catatan'],
        ];
        $denied = [$this->staff('panitia'), $this->staff('petugas_tes'), $this->staff('pimpinan')];

        foreach ($routes as [$method, $url]) {
            $this->fresh();
            $this->{$method}($url)->assertRedirectTo(site_url('masuk'));

            foreach ($denied as $user) {
                $this->actingAs($user)->{$method}($url)->assertRedirectTo(site_url('admin/akses-ditolak'));
            }
        }

        $this->fresh();
        $this->actingAs($this->staff('admin'))->get('admin/tes/nilai/persetujuan')->assertOK();
        $this->fresh();
        $this->actingAs($this->staff('superadmin'))->get('admin/tes/nilai/persetujuan/sesi/' . $session)->assertOK();
    }

    public function testDeniedStaffCannotChangeScores(): void
    {
        $s = $this->scenario();

        foreach (['panitia', 'petugas_tes'] as $group) {
            $this->fresh();
            $user = $this->staff($group);
            $this->actingAs($user)->post('admin/tes/nilai/persetujuan/sesi/' . $s['session'] . '/setujui');
            $this->actingAs($user)->post('admin/tes/nilai/persetujuan/sesi/' . $s['session'] . '/umumkan');
            $this->actingAs($user)->post('admin/tes/nilai/persetujuan/sesi/' . $s['session'] . '/buka', ['result_id' => $s['results']['dewiA'], 'alasan' => 'Salah ketik']);
        }

        $this->assertSame('draft', $this->resultStatus($s['results']['budiA']));
        $this->assertSame('approved', $this->resultStatus($s['results']['dewiA']));
    }

    public function testListShowsCountsAndFilters(): void
    {
        $s     = $this->scenario();
        $empty = $this->makeSession(['label' => 'Sesi Siang', 'starts_at' => '10:00:00', 'ends_at' => '12:00:00']);
        $admin = $this->staff('admin');

        $this->assertInertia($this->actingAs($admin)->get('admin/tes/nilai/persetujuan'), 'Tes/NilaiPersetujuan', function (array $props) use ($s, $empty): void {
            $this->assertSame(2, $props['componentCount']);
            $rows = array_column($props['sessions']['data'], null, 'id');
            $this->assertSame(3, $rows[$s['session']]['seated']);
            $this->assertSame(2, $rows[$s['session']]['complete']);
            $this->assertSame(['draft' => 3, 'approved' => 2, 'published' => 0], $rows[$s['session']]['counts']);
            $this->assertSame(0, $rows[$empty]['seated']);
            $this->assertSame(site_url('admin/tes/nilai/persetujuan/sesi/' . $s['session']), $rows[$s['session']]['url']);
            $this->assertSame('Persetujuan Nilai', $props['breadcrumbs'][2]['label']);
        });

        $this->assertInertia($this->actingAs($admin)->get('admin/tes/nilai/persetujuan?filter[nilai]=ada-draf'), 'Tes/NilaiPersetujuan', function (array $props) use ($s): void {
            $this->assertSame([$s['session']], array_column($props['sessions']['data'], 'id'));
        });

        $this->assertInertia($this->actingAs($admin)->get('admin/tes/nilai/persetujuan?filter[nilai]=ada-diumumkan'), 'Tes/NilaiPersetujuan', function (array $props): void {
            $this->assertSame([], $props['sessions']['data']);
        });
    }

    public function testSessionRosterIsReadOnlyWithStatusPerValue(): void
    {
        $s         = $this->scenario();
        $cancelled = $this->makeApplicant(['status' => 'cancelled', 'full_name' => 'Eko Batal', 'name_key' => 'eko batal']);
        $this->makeAssignment((int) $cancelled['id'], $s['session']);

        $this->assertInertia($this->actingAs($this->staff('admin'))->get('admin/tes/nilai/persetujuan/sesi/' . $s['session']), 'Tes/NilaiPersetujuanSesi', function (array $props) use ($s): void {
            $this->assertSame(['Akademik', 'Tahfidz'], array_column($props['components'], 'name'));
            $this->assertSame('2', $props['components'][0]['weight']);
            $this->assertSame(['Budi Santoso', 'Citra Lestari', 'Dewi Anggraini'], array_column($props['rows'], 'name'));

            [$budi, $citra, $dewi] = $props['rows'];
            $this->assertTrue($budi['complete']);
            $this->assertTrue($budi['canApprove']);
            $this->assertFalse($budi['canPublish']);
            $this->assertSame('90', $budi['cells'][0]['value']);
            $this->assertSame('draft', $budi['cells'][0]['status']);
            $this->assertSame('Teliti sekali', $budi['cells'][0]['note']);
            $this->assertSame('160', $budi['total']);
            $this->assertSame('83,33', $budi['weightedTotal']);

            $this->assertFalse($citra['complete']);
            $this->assertFalse($citra['canApprove']);
            $this->assertNull($citra['cells'][1]['value']);

            $this->assertSame('approved', $dewi['status']);
            $this->assertTrue($dewi['canPublish']);
            $this->assertSame(
                ['seated' => 3, 'complete' => 2, 'draft' => 3, 'approved' => 2, 'published' => 0, 'toApprove' => 1, 'toPublish' => 1],
                $props['counts'],
            );
            $this->assertSame(site_url('admin/tes/nilai/persetujuan/sesi/' . $s['session'] . '/setujui'), $props['links']['approve']);
            $this->assertSame(site_url('admin/tes/nilai/sesi/' . $s['session']), $props['links']['entry']);
        });

        $this->actingAs($this->staff('admin'))->get('admin/tes/nilai/persetujuan/sesi/99999')->assertStatus(404);
    }

    public function testApproveAllThenPublishAll(): void
    {
        $s     = $this->scenario();
        $admin = $this->staff('admin');
        $url   = 'admin/tes/nilai/persetujuan/sesi/' . $s['session'];

        $this->actingAs($admin)->post($url . '/setujui')->assertRedirectTo(site_url($url));
        $this->assertSame(lang('TesNilaiPersetujuan.approveDone', [1]), session()->getFlashdata('message'));
        $this->assertSame('approved', $this->resultStatus($s['results']['budiA']));
        $this->assertSame('approved', $this->resultStatus($s['results']['budiB']));
        $this->assertSame('draft', $this->resultStatus($s['results']['citraA']), 'incomplete rows wait');

        $this->actingAs($admin)->post($url . '/setujui');
        $this->assertSame(lang('TesNilaiPersetujuan.approveNone'), session()->getFlashdata('error'));

        $this->actingAs($admin)->post($url . '/umumkan')->assertRedirectTo(site_url($url));
        $this->assertSame(lang('TesNilaiPersetujuan.publishDone', [2]), session()->getFlashdata('message'));
        $this->assertSame('published', $this->resultStatus($s['results']['budiA']));
        $this->assertSame('published', $this->resultStatus($s['results']['dewiB']));
        $this->seeInDatabase('test_summaries', ['registration_id' => $s['budi']['id'], 'status' => 'published']);
        $this->seeInDatabase('audit_logs', ['event' => 'score_published', 'subject_id' => (string) $s['dewi']['id']]);
    }

    public function testApproveChosenRowsOnly(): void
    {
        $s     = $this->scenario();
        $admin = $this->staff('admin');
        $url   = 'admin/tes/nilai/persetujuan/sesi/' . $s['session'];

        // Citra is not complete: the whole call is refused.
        $this->actingAs($admin)->post($url . '/setujui', ['registration_ids' => [(string) $s['budi']['id'], (string) $s['citra']['id']]]);
        $this->assertSame(lang('TesNilaiPersetujuan.approveNotReady', ['Citra Lestari']), session()->getFlashdata('error'));
        $this->assertSame('draft', $this->resultStatus($s['results']['budiA']));

        // Someone from another session.
        $other = $this->makeApplicant();
        $this->actingAs($admin)->post($url . '/setujui', ['registration_ids' => [(string) $other['id']]]);
        $this->assertSame(lang('TesNilaiPersetujuan.notInSession'), session()->getFlashdata('error'));

        $this->actingAs($admin)->post($url . '/setujui', ['registration_ids' => [(string) $s['budi']['id']]]);
        $this->assertSame('approved', $this->resultStatus($s['results']['budiA']));

        // Publishing only Dewi.
        $this->actingAs($admin)->post($url . '/umumkan', ['registration_ids' => [(string) $s['dewi']['id']]]);
        $this->assertSame('published', $this->resultStatus($s['results']['dewiA']));
        $this->assertSame('approved', $this->resultStatus($s['results']['budiA']));
    }

    public function testReopenNeedsAReason(): void
    {
        $s     = $this->scenario();
        $admin = $this->staff('admin');
        $url   = 'admin/tes/nilai/persetujuan/sesi/' . $s['session'];

        $this->actingAs($admin)->post($url . '/buka', ['result_id' => (string) $s['results']['dewiA'], 'alasan' => 'abc']);
        $this->assertSame(['alasan' => lang('TesNilaiPersetujuan.reasonRequired')], session()->getFlashdata('errors'));
        $this->assertSame('approved', $this->resultStatus($s['results']['dewiA']));

        $this->actingAs($admin)->post($url . '/buka', ['result_id' => (string) $s['results']['dewiA'], 'alasan' => 'Salah ketik nilai'])->assertRedirectTo(site_url($url));
        $this->assertSame(lang('TesNilaiPersetujuan.reopenDone', ['Akademik', 'Dewi Anggraini']), session()->getFlashdata('message'));
        $this->assertSame('draft', $this->resultStatus($s['results']['dewiA']));
        $this->seeInDatabase('test_result_versions', ['test_result_id' => $s['results']['dewiA'], 'reason' => 'Salah ketik nilai', 'status' => 'draft']);

        // A result of someone outside the session.
        $other  = $this->makeApplicant();
        $result = $this->score((int) $other['id'], (int) model(TestComponentModel::class, false)->first()['id'], ['status' => 'approved']);
        $this->actingAs($admin)->post($url . '/buka', ['result_id' => (string) $result, 'alasan' => 'Salah ketik nilai']);
        $this->assertSame(lang('TesNilaiPersetujuan.notInSession'), session()->getFlashdata('error'));
        $this->assertSame('approved', $this->resultStatus($result));
    }

    public function testCommitteeNote(): void
    {
        $s     = $this->scenario();
        $admin = $this->staff('admin');
        $url   = 'admin/tes/nilai/persetujuan/sesi/' . $s['session'];

        $this->actingAs($admin)->post($url . '/catatan', ['registration_id' => (string) $s['budi']['id'], 'catatan' => str_repeat('x', 256)]);
        $this->assertSame(['catatan' => lang('TesNilaiPersetujuan.noteTooLong')], session()->getFlashdata('errors'));

        $this->actingAs($admin)->post($url . '/catatan', ['registration_id' => (string) $s['budi']['id'], 'catatan' => 'Cocok kelas tahfidz'])->assertRedirectTo(site_url($url));
        $this->assertSame(lang('TesNilaiPersetujuan.noteSaved', ['Budi Santoso']), session()->getFlashdata('message'));
        $this->seeInDatabase('test_summaries', ['registration_id' => $s['budi']['id'], 'recommendation' => 'Cocok kelas tahfidz']);
        $this->seeInDatabase('audit_logs', ['event' => 'updated', 'subject_type' => 'registrations', 'subject_id' => (string) $s['budi']['id']]);

        $this->assertInertia($this->actingAs($admin)->get($url), 'Tes/NilaiPersetujuanSesi', function (array $props): void {
            $this->assertSame('Cocok kelas tahfidz', $props['rows'][0]['recommendation']);
        });

        $other = $this->makeApplicant();
        $this->actingAs($admin)->post($url . '/catatan', ['registration_id' => (string) $other['id'], 'catatan' => 'X']);
        $this->assertSame(lang('TesNilaiPersetujuan.notInSession'), session()->getFlashdata('error'));
    }
}
