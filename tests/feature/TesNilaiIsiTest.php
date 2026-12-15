<?php

declare(strict_types=1);

use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Modules\Tes\Models\TestComponentModel;
use Modules\Tes\Models\TestResultModel;
use Modules\Tes\Services\ScoreEntry;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Tes\TesFixtures;
use Tests\Support\Tes\TesJadwalHelpers;

/**
 * Isi Nilai (React pages Tes/Nilai and Tes/NilaiSesi, overhaul stage 12, D-123): permission nilai.input, the
 * session list with progress (today first, then past, then upcoming), one session's sheet (who may get values,
 * locked results, notes), saving drafts through ScoreEntry with per-box errors, and the history of one result.
 *
 * @internal
 */
final class TesNilaiIsiTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use TesFixtures;
    use TesJadwalHelpers;

    protected $namespace;
    protected $refresh = true;

    /**
     * @param array<string, mixed> $overrides
     */
    private function component(array $overrides = []): int
    {
        static $order = 0;

        return (int) model(TestComponentModel::class, false)->insert($overrides + [
            'academic_year_id' => $this->currentYearId(),
            'code'             => 'akademik',
            'name'             => 'Akademik',
            'kind'             => 'score',
            'min_score'        => 0,
            'max_score'        => 100,
            'sort_order'       => ++$order * 10,
            'is_active'        => 1,
        ]);
    }

    private function seated(int $session, string $status = 'present', string $name = ''): int
    {
        $id = (int) $this->makeApplicant($name === '' ? [] : ['full_name' => $name, 'name_key' => strtolower($name)])['id'];
        $this->makeAssignment($id, $session, ['status' => $status]);

        return $id;
    }

    public function testPermissions(): void
    {
        $session = $this->makeSession();
        $reg     = $this->seated($session);
        $comp    = $this->component();
        $result  = (int) model(TestResultModel::class, false)->insert(['registration_id' => $reg, 'component_id' => $comp, 'score' => 70, 'status' => 'draft', 'version' => 1]);
        $routes  = [
            ['get', 'admin/tes/nilai'],
            ['get', 'admin/tes/nilai/sesi/' . $session],
            ['post', 'admin/tes/nilai/sesi/' . $session . '/simpan'],
            ['get', 'admin/tes/nilai/riwayat/' . $result],
        ];
        $denied = [$this->makeStaff('pimpinan'), $this->makeStaff('bendahara')];

        foreach ($routes as [$method, $url]) {
            $this->resetTesVisitor();
            $this->{$method}($url)->assertRedirectTo(site_url('masuk'));

            foreach ($denied as $user) {
                $this->actingAs($user)->{$method}($url)->assertRedirectTo(site_url('admin/akses-ditolak'));
            }
        }

        foreach (['petugas_tes', 'panitia', 'admin'] as $group) {
            $this->resetTesVisitor();
            $user = $this->makeStaff($group);
            $this->assertInertia($this->actingAs($user)->get('admin/tes/nilai'), 'Tes/Nilai');
            $this->assertInertia($this->actingAs($user)->get('admin/tes/nilai/sesi/' . $session), 'Tes/NilaiSesi');
            $this->actingAs($user)->get('admin/tes/nilai/riwayat/' . $result)->assertOK();
        }
    }

    public function testListShowsTodayFirstThenPastThenUpcomingWithProgress(): void
    {
        $room      = $this->makeRoom(['name' => 'Ruang Mawar']);
        $today     = $this->makeSession(['test_date' => date('Y-m-d'), 'label' => 'Hari ini', 'room_id' => $room]);
        $tomorrow  = $this->makeSession(['test_date' => date('Y-m-d', strtotime('+1 day')), 'label' => 'Besok']);
        $old       = $this->makeSession(['test_date' => date('Y-m-d', strtotime('-7 days')), 'label' => 'Lama']);
        $yesterday = $this->makeSession(['test_date' => date('Y-m-d', strtotime('-1 day')), 'label' => 'Kemarin']);
        $this->makeSession(['academic_year' => '2026/2027', 'test_date' => date('Y-m-d'), 'label' => 'Tahun lalu']);
        $akademik = $this->component();
        $quran    = $this->component(['code' => 'quran', 'name' => 'Quran', 'kind' => 'grade', 'min_score' => null, 'max_score' => null, 'grade_options' => '["A","B"]']);

        $full    = $this->seated($today);
        $partial = $this->seated($today);
        $this->seated($today, 'absent');
        $gone = $this->seated($today);
        db_connect()->table('registrations')->where('id', $gone)->update(['status' => 'cancelled']);

        $results = model(TestResultModel::class, false);
        $results->insert(['registration_id' => $full, 'component_id' => $akademik, 'score' => 80, 'status' => 'approved', 'version' => 1]);
        $results->insert(['registration_id' => $full, 'component_id' => $quran, 'grade' => 'A', 'status' => 'draft', 'version' => 1]);
        $results->insert(['registration_id' => $partial, 'component_id' => $akademik, 'score' => 60, 'status' => 'draft', 'version' => 1]);

        $this->assertInertia($this->actingAs($this->makeStaff('petugas_tes'))->get('admin/tes/nilai'), 'Tes/Nilai', function (array $props) use ($today, $yesterday, $old, $tomorrow): void {
            $this->assertSame(['Dasbor', 'Nilai', 'Isi Nilai'], array_column($props['breadcrumbs'], 'label'));
            $this->assertTrue($props['hasComponents']);
            $this->assertSame([$today, $yesterday, $old, $tomorrow], array_column($props['sessions']['data'], 'id'));

            $row = $props['sessions']['data'][0];
            $this->assertTrue($row['today']);
            $this->assertSame('Ruang Mawar', $row['room']);
            $this->assertSame(3, $row['seated'], 'cancelled registrations do not count');
            $this->assertSame(2, $row['present']);
            $this->assertSame(1, $row['complete']);
            $this->assertSame(['draft' => 2, 'approved' => 1, 'published' => 0], $row['statuses']);
            $this->assertSame(site_url('admin/tes/nilai/sesi/' . $today), $row['url']);
            $this->assertNull($props['links']['components'], 'Petugas Tes cannot set components');
        });

        $this->resetTesVisitor();
        $this->assertInertia($this->actingAs($this->makeStaff('admin'))->get('admin/tes/nilai?filter[ruang]=' . $room . '&sort=-tanggal'), 'Tes/Nilai', function (array $props) use ($today): void {
            $this->assertSame([$today], array_column($props['sessions']['data'], 'id'));
            $this->assertNotNull($props['links']['components']);
        });
    }

    public function testSheetShowsEveryParticipantWithLockedAndDisabledRows(): void
    {
        $session  = $this->makeSession(['label' => 'Sesi Pagi']);
        $akademik = $this->component();
        $quran    = $this->component(['code' => 'quran', 'name' => 'Quran', 'kind' => 'grade', 'min_score' => null, 'max_score' => null, 'grade_options' => '["A","B"]']);
        $this->component(['code' => 'lama', 'name' => 'Lama', 'is_active' => 0]);

        $present = $this->seated($session, 'present', 'Ahmad Fauzi');
        $pending = $this->seated($session, 'pending', 'Budi Santoso');
        $locked  = $this->seated($session, 'finished', 'Citra Dewi');
        $gone    = $this->seated($session);
        db_connect()->table('registrations')->where('id', $gone)->update(['deleted_at' => date('Y-m-d H:i:s')]);
        $results = model(TestResultModel::class, false);
        $results->insert(['registration_id' => $present, 'component_id' => $akademik, 'score' => 87.5, 'note' => 'Teliti', 'status' => 'draft', 'version' => 2]);
        $results->insert(['registration_id' => $locked, 'component_id' => $akademik, 'score' => 90, 'status' => 'approved', 'version' => 1]);
        $results->insert(['registration_id' => $locked, 'component_id' => $quran, 'grade' => 'A', 'status' => 'published', 'version' => 1]);

        $this->assertInertia($this->actingAs($this->makeStaff('petugas_tes'))->get('admin/tes/nilai/sesi/' . $session), 'Tes/NilaiSesi', function (array $props) use ($present, $pending, $locked, $akademik, $quran): void {
            $this->assertSame('Nilai Sesi Pagi', $props['title']);
            $this->assertSame(['Dasbor', 'Nilai', 'Isi Nilai', 'Sesi Pagi'], array_column($props['breadcrumbs'], 'label'));
            $this->assertTrue($props['session']['editable']);
            $this->assertSame(['Akademik', 'Quran'], array_column($props['components'], 'name'), 'active only, in order');
            $this->assertSame(['A', 'B'], $props['components'][1]['options']);
            $this->assertSame([$present, $pending, $locked], array_column($props['rows'], 'id'));
            $this->assertSame(['seated' => 3, 'eligible' => 2, 'complete' => 1], $props['counts']);

            [$first, $second, $third] = $props['rows'];
            $this->assertTrue($first['canEnter']);
            $this->assertSame('Teliti', $first['note']);
            $this->assertFalse($first['noteLocked']);
            $this->assertSame(['value' => '87.5', 'status' => 'draft', 'version' => 2], array_intersect_key($first['cells'][(string) $akademik], array_flip(['value', 'status', 'version'])));
            $this->assertSame(['resultId' => null, 'value' => '', 'status' => null, 'version' => 0], $first['cells'][(string) $quran]);

            $this->assertFalse($second['canEnter']);
            $this->assertSame('pending', $second['attendance']);

            $this->assertTrue($third['noteLocked']);
            $this->assertTrue($third['complete']);
            $this->assertSame('published', $third['cells'][(string) $quran]['status']);
        });

        $this->resetTesVisitor();
        $this->actingAs($this->makeStaff('petugas_tes'))->get('admin/tes/nilai/sesi/999999')->assertStatus(404);
    }

    public function testSaveDraftsAndShowErrorsPerBox(): void
    {
        $session  = $this->makeSession();
        $akademik = $this->component();
        $reg      = $this->seated($session);
        $absent   = $this->seated($session, 'absent');
        $staff    = $this->makeStaff('petugas_tes');
        $url      = 'admin/tes/nilai/sesi/' . $session . '/simpan';

        $result = $this->actingAs($staff)->post($url, ['rows' => [$reg => [$akademik => ['score' => '88']]]]);
        $result->assertRedirectTo(site_url('admin/tes/nilai/sesi/' . $session));
        $result->assertSessionHas('message', '1 nilai tersimpan sebagai draf.');
        $this->seeInDatabase('test_results', ['registration_id' => $reg, 'component_id' => $akademik, 'score' => '88.00', 'entered_by' => $staff->id]);

        $this->resetTesVisitor();
        $result = $this->actingAs($staff)->post($url, ['rows' => [$reg => [$akademik => '101'], $absent => [$akademik => '50']]]);
        $result->assertSessionHas('error');
        $errors = session('errors');
        $this->assertStringContainsString('0 sampai 100', $errors['rows.' . $reg . '.' . $akademik]);
        $this->assertStringContainsString('belum dicatat hadir', $errors['rows.' . $absent]);
        $this->seeInDatabase('test_results', ['registration_id' => $reg, 'score' => '88.00', 'version' => 1]);

        $this->resetTesVisitor();
        $this->actingAs($staff)->post($url, ['rows' => [$reg => [$akademik => '88']]])->assertSessionHas('message', 'Tidak ada perubahan. Nilai sama dengan yang sudah tersimpan.');

        $this->resetTesVisitor();
        $this->actingAs($staff)->post($url, [])->assertSessionHas('message', 'Belum ada perubahan untuk disimpan.');

        $this->resetTesVisitor();
        $old = $this->makeSession(['academic_year' => '2026/2027']);
        $this->actingAs($staff)->post('admin/tes/nilai/sesi/' . $old . '/simpan', ['rows' => [$reg => [$akademik => '1']]])->assertSessionHas('error');
        $this->assertStringContainsString('bukan milik tahun ajaran', session('error'));
    }

    public function testSaveAcceptsAnInertiaJsonBody(): void
    {
        $session  = $this->makeSession();
        $akademik = $this->component();
        $reg      = $this->seated($session);

        $this->actingAs($this->makeStaff('panitia'))
            ->withHeaders($this->inertiaHeaders(['Content-Type' => 'application/json']))
            ->withBody(json_encode(['rows' => [(string) $reg => [(string) $akademik => ['score' => '75.25'], 'note' => 'Rajin']]]))
            ->post('admin/tes/nilai/sesi/' . $session . '/simpan');

        $this->seeInDatabase('test_results', ['registration_id' => $reg, 'score' => '75.25', 'note' => 'Rajin']);
    }

    public function testHistoryListsTheVersionsNewestFirst(): void
    {
        $session  = $this->makeSession();
        $akademik = $this->component();
        $reg      = $this->seated($session);
        $staff    = $this->makeStaff('petugas_tes');
        $entry    = new ScoreEntry();
        $entry->saveDrafts($session, [$reg => [$akademik => '70']], (int) $staff->id);
        $entry->saveDrafts($session, [$reg => [$akademik => '']], (int) $staff->id);
        $id = (int) db_connect()->table('test_results')->get()->getRowArray()['id'];

        $result = $this->actingAs($staff)->get('admin/tes/nilai/riwayat/' . $id);
        $result->assertOK();
        $versions = json_decode($result->getJSON(), true)['versions'];

        $this->assertSame([2, 1], array_column($versions, 'version'));
        $this->assertNull($versions[0]['value']);
        $this->assertSame('70', $versions[1]['value']);
        $this->assertSame('draft', $versions[1]['status']);
        $this->assertSame('Petugas petugas_tes', $versions[1]['by']);

        $this->resetTesVisitor();
        $this->actingAs($staff)->get('admin/tes/nilai/riwayat/999999')->assertStatus(404);
    }
}
