<?php

declare(strict_types=1);

use CodeIgniter\I18n\Time;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pengumuman\Models\AdmissionResultModel;
use Modules\Pengumuman\Models\AnnouncementModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * Hasil Seleksi (overhaul stage 13, D-124, D-156): roles, the list with filters and counts, deciding one or
 * several results (placed outcomes need a class, locked results are skipped), approving, reopening with a reason,
 * and attaching approved results to a result announcement, with the audit rows of each step.
 *
 * @internal
 */
final class HasilSeleksiTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use RegistrationFixtures;

    protected $namespace;
    protected $refresh        = true;
    private int $slugSequence = 0;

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
    private function announcement(array $overrides = []): int
    {
        $this->slugSequence++;

        return (int) model(AnnouncementModel::class, false)->insert($overrides + [
            'academic_year_id' => $this->currentYearId(),
            'kind'             => 'result',
            'slug'             => 'hasil-uji-' . $this->slugSequence,
            'title'            => 'Hasil Seleksi Uji ' . $this->slugSequence,
            'body'             => 'Isi pengumuman.',
            'status'           => 'approved',
            'publish_at'       => Time::now()->addDays(2)->toDateTimeString(),
        ]);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function admission(int $registrationId, array $overrides = []): int
    {
        return (int) model(AdmissionResultModel::class, false)->insert($overrides + [
            'registration_id' => $registrationId,
            'outcome'         => 'cadangan',
            'status'          => 'draft',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function resultOf(int $registrationId): array
    {
        return (array) model(AdmissionResultModel::class, false)->forRegistration($registrationId);
    }

    public function testRolesAndGuests(): void
    {
        $routes = [
            ['get', 'admin/hasil-seleksi'],
            ['post', 'admin/hasil-seleksi/tetapkan'],
            ['post', 'admin/hasil-seleksi/setujui'],
            ['post', 'admin/hasil-seleksi/buka'],
            ['post', 'admin/hasil-seleksi/masukkan'],
            ['get', 'admin/pengaturan/hasil-seleksi'],
            ['post', 'admin/pengaturan/hasil-seleksi'],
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
        $this->actingAs($this->staff('admin'))->get('admin/hasil-seleksi')->assertOK();
        $this->fresh();
        $this->actingAs($this->staff('superadmin'))->get('admin/pengaturan/hasil-seleksi')->assertOK();
    }

    public function testPanitiaCannotDecideOrApprove(): void
    {
        $reg = $this->makeRegistration();
        $this->admission((int) $reg['id']);
        $panitia = $this->staff('panitia');

        $this->actingAs($panitia)->post('admin/hasil-seleksi/tetapkan', ['registration_ids' => [$reg['id']], 'hasil' => 'diterima', 'kelas' => 'pilihan']);
        $this->actingAs($panitia)->post('admin/hasil-seleksi/setujui', ['registration_ids' => [$reg['id']]]);

        $this->assertSame('cadangan', $this->resultOf((int) $reg['id'])['outcome']);
        $this->assertSame('draft', $this->resultOf((int) $reg['id'])['status']);
        $this->dontSeeInDatabase('audit_logs', ['event' => 'result_decided']);
    }

    public function testListShowsTheYearWithFiltersCountsAndScores(): void
    {
        $budi      = $this->makeRegistration(['full_name' => 'Budi Santoso', 'name_key' => 'budi santoso']);
        $citra     = $this->makeRegistration(['full_name' => 'Citra Lestari', 'name_key' => 'citra lestari']);
        $dewi      = $this->makeRegistration(['full_name' => 'Dewi Anggraini', 'name_key' => 'dewi anggraini']);
        $cancelled = $this->makeRegistration(['full_name' => 'Eko Batal', 'name_key' => 'eko batal', 'status' => 'cancelled']);
        $older     = $this->makeRegistration(['wave_id' => $this->makeWave(['academic_year_id' => $this->makeAcademicYear('2026/2027')])]);
        $shown     = $this->announcement(['publish_at' => Time::now()->subHours(1)->toDateTimeString()]);

        $this->admission((int) $budi['id'], ['outcome' => 'diterima', 'class_type_id' => $this->regularClassId(), 'note' => 'Selamat']);
        $this->admission((int) $citra['id'], ['status' => 'approved', 'announcement_id' => $shown]);
        db_connect()->table('test_summaries')->insert(['registration_id' => $budi['id'], 'total' => 160, 'weighted_total' => 83.33, 'status' => 'approved']);

        $admin = $this->staff('admin');

        $this->assertInertia($this->actingAs($admin)->get('admin/hasil-seleksi'), 'Pengumuman/HasilSeleksi', function (array $props) use ($budi, $citra, $dewi, $cancelled, $older, $shown): void {
            $rows = array_column($props['results']['data'], null, 'id');
            $this->assertArrayHasKey($budi['id'], $rows);
            $this->assertArrayHasKey($dewi['id'], $rows);
            $this->assertArrayNotHasKey($cancelled['id'], $rows, 'cancelled registrations are left out');
            $this->assertArrayNotHasKey($older['id'], $rows, 'other years are left out');
            $this->assertSame(['total' => 3, 'none' => 1, 'draft' => 1, 'approved' => 1, 'published' => 0, 'attachable' => 0, 'draftOnVisible' => 0], $props['results']['counts']);

            $this->assertSame('Diterima', $rows[$budi['id']]['result']['outcomeLabel']);
            $this->assertSame('Kelas Reguler', $rows[$budi['id']]['result']['placedClass']);
            $this->assertSame('Selamat', $rows[$budi['id']]['result']['note']);
            $this->assertSame(['total' => '160', 'weightedTotal' => '83,33', 'status' => 'approved'], $rows[$budi['id']]['score']);
            $this->assertNull($rows[$dewi['id']]['result']);
            $this->assertSame(['id' => $shown, 'title' => 'Hasil Seleksi Uji 1', 'visible' => true], $rows[$citra['id']]['result']['announcement']);

            $this->assertTrue($props['access']['approve']);
            $this->assertSame([$shown], array_column($props['announcements'], 'id'));
            $this->assertSame(1, $props['announcements'][0]['attached']);
            $this->assertSame(['diterima', 'cadangan', 'tidak_diterima'], array_column($props['options']['outcomes'], 'value'));
            $this->assertTrue($props['options']['outcomes'][0]['placed']);
            $this->assertSame('Hasil Seleksi', $props['breadcrumbs'][2]['label']);
        });

        $filtered = [
            'filter[status]=belum'                     => [$dewi['id']],
            'filter[status]=disetujui'                 => [$citra['id']],
            'filter[hasil]=diterima'                   => [$budi['id']],
            'filter[hasil]=belum'                      => [$dewi['id']],
            'filter[pengumuman]=' . $shown             => [$citra['id']],
            'filter[pengumuman]=tanpa'                 => [$budi['id']],
            'q=lestari'                                => [$citra['id']],
            'filter[kelas]=' . $this->regularClassId() => [$budi['id'], $citra['id'], $dewi['id']],
        ];

        foreach ($filtered as $query => $expected) {
            $this->assertInertia($this->actingAs($admin)->get('admin/hasil-seleksi?' . $query), 'Pengumuman/HasilSeleksi', function (array $props) use ($expected, $query): void {
                $ids = array_column($props['results']['data'], 'id');
                sort($ids);
                $this->assertSame(array_map('intval', $expected), $ids, $query);
                $this->assertSame(count($expected), $props['results']['counts']['total'], $query);
            });
        }
    }

    public function testDecideOneNeedsAClassForPlacedOutcomes(): void
    {
        $reg   = $this->makeRegistration();
        $admin = $this->staff('admin');
        $id    = (int) $reg['id'];

        $this->actingAs($admin)->post('admin/hasil-seleksi/tetapkan', ['registration_ids' => [$id], 'hasil' => 'diterima', 'kelas' => ''])
            ->assertSessionHas('errors', ['kelas' => 'Pilih kelas.']);
        $this->actingAs($admin)->post('admin/hasil-seleksi/tetapkan', ['registration_ids' => [$id], 'hasil' => 'lulus'])
            ->assertSessionHas('errors', ['hasil' => 'Pilih hasil seleksi.']);
        $this->actingAs($admin)->post('admin/hasil-seleksi/tetapkan', ['registration_ids' => [$id], 'hasil' => 'cadangan', 'catatan' => str_repeat('a', 256)])
            ->assertSessionHas('errors', ['catatan' => 'Catatan paling banyak 255 huruf.']);
        $this->assertNull(model(AdmissionResultModel::class, false)->forRegistration($id));

        $this->actingAs($admin)->post('admin/hasil-seleksi/tetapkan', [
            'registration_ids' => [$id], 'hasil' => 'diterima', 'kelas' => (string) $this->regularClassId(), 'catatan' => ' Selamat bergabung ', 'query' => 'filter[status]=belum',
        ])->assertRedirectTo(site_url('admin/hasil-seleksi?filter%5Bstatus%5D=belum'));

        $result = $this->resultOf($id);
        $this->assertSame(['diterima', $this->regularClassId(), 'Selamat bergabung', 'draft', (int) $admin->id], [$result['outcome'], (int) $result['class_type_id'], $result['note'], $result['status'], (int) $result['decided_by']]);
        $this->seeInDatabase('audit_logs', ['event' => 'result_decided', 'subject_type' => 'admission_results', 'subject_id' => (string) $result['id'], 'user_id' => $admin->id]);

        // A non-placed outcome stores no class; the same decision again writes nothing.
        $this->actingAs($admin)->post('admin/hasil-seleksi/tetapkan', ['registration_ids' => [$id], 'hasil' => 'cadangan', 'kelas' => (string) $this->regularClassId()]);
        $this->assertNull($this->resultOf($id)['class_type_id']);
        $this->actingAs($admin)->post('admin/hasil-seleksi/tetapkan', ['registration_ids' => [$id], 'hasil' => 'cadangan'])
            ->assertSessionHas('warning', 'Tidak ada yang berubah.');
        $this->assertSame(2, db_connect()->table('audit_logs')->where('event', 'result_decided')->countAllResults());
    }

    public function testBulkDecisionByFilterUsesEachChildsClassAndSkipsLockedResults(): void
    {
        $tahfidz = $this->makeClassType(2, 'Kelas Tahfidz');
        $a       = $this->makeRegistration(['class_type_id' => $tahfidz]);
        $b       = $this->makeRegistration();
        $locked  = $this->makeRegistration();
        $this->admission((int) $locked['id'], ['status' => 'approved']);
        $admin = $this->staff('admin');

        $this->actingAs($admin)->post('admin/hasil-seleksi/tetapkan', ['semua' => '1', 'query' => '', 'hasil' => 'diterima', 'kelas' => 'pilihan'])
            ->assertSessionHas('message', 'Hasil 2 calon murid disimpan sebagai draf. 1 dilewati karena sudah disetujui atau diumumkan.');

        $this->assertSame($tahfidz, (int) $this->resultOf((int) $a['id'])['class_type_id']);
        $this->assertSame($this->regularClassId(), (int) $this->resultOf((int) $b['id'])['class_type_id']);
        $this->assertSame('cadangan', $this->resultOf((int) $locked['id'])['outcome']);

        // Only the filtered rows: the Tahfidz class.
        $this->actingAs($admin)->post('admin/hasil-seleksi/tetapkan', ['semua' => '1', 'query' => 'filter[kelas]=' . $tahfidz, 'hasil' => 'tidak_diterima']);
        $this->assertSame('tidak_diterima', $this->resultOf((int) $a['id'])['outcome']);
        $this->assertSame('diterima', $this->resultOf((int) $b['id'])['outcome']);
    }

    public function testUnknownOrCancelledRegistrationsRefuseTheWholeRequest(): void
    {
        $ok        = $this->makeRegistration();
        $cancelled = $this->makeRegistration(['status' => 'cancelled']);

        $this->actingAs($this->staff('admin'))->post('admin/hasil-seleksi/tetapkan', ['registration_ids' => [$ok['id'], $cancelled['id']], 'hasil' => 'cadangan'])
            ->assertSessionHas('error');
        $this->assertNull(model(AdmissionResultModel::class, false)->forRegistration((int) $ok['id']));
    }

    public function testApproveAndReopenWithAReason(): void
    {
        $reg   = $this->makeRegistration();
        $id    = (int) $reg['id'];
        $other = $this->makeRegistration();
        $this->admission($id, ['outcome' => 'diterima', 'class_type_id' => $this->regularClassId()]);
        $admin = $this->staff('admin');

        $this->actingAs($admin)->post('admin/hasil-seleksi/setujui', ['registration_ids' => [$id, $other['id']]])
            ->assertSessionHas('message', 'Hasil 1 calon murid disetujui.');
        $result = $this->resultOf($id);
        $this->assertSame(['approved', (int) $admin->id], [$result['status'], (int) $result['approved_by']]);
        $this->assertNotNull($result['approved_at']);
        $this->seeInDatabase('audit_logs', ['event' => 'result_approved', 'subject_id' => (string) $result['id']]);

        // Locked: a new decision skips it.
        $this->actingAs($admin)->post('admin/hasil-seleksi/tetapkan', ['registration_ids' => [$id], 'hasil' => 'cadangan']);
        $this->assertSame('diterima', $this->resultOf($id)['outcome']);

        $this->actingAs($admin)->post('admin/hasil-seleksi/buka', ['registration_id' => $id, 'alasan' => 'abc'])
            ->assertSessionHas('errors', ['alasan' => 'Tulis alasan, minimal 5 huruf.']);
        $this->assertSame('approved', $this->resultOf($id)['status']);

        $this->actingAs($admin)->post('admin/hasil-seleksi/buka', ['registration_id' => $id, 'alasan' => 'Kelas salah dipilih'])
            ->assertSessionHas('message', 'Hasil dibuka lagi dan kembali menjadi draf.');
        $result = $this->resultOf($id);
        $this->assertSame('draft', $result['status']);
        $this->assertNull($result['approved_by']);
        $row = db_connect()->table('audit_logs')->where('event', 'result_returned')->get()->getRowArray();
        $this->assertStringContainsString('Kelas salah dipilih', (string) $row['new_values']);

        $this->actingAs($admin)->post('admin/hasil-seleksi/buka', ['registration_id' => $id, 'alasan' => 'Sekali lagi'])
            ->assertSessionHas('error', 'Hasil ' . $reg['full_name'] . ' masih draf, jadi tidak perlu dibuka lagi.');
    }

    public function testReopenDetachesFromAScheduledAnnouncementButKeepsAVisibleOne(): void
    {
        $scheduled = $this->announcement();
        $visible   = $this->announcement(['publish_at' => Time::now()->subHours(1)->toDateTimeString(), 'status' => 'published']);
        $a         = $this->makeRegistration();
        $b         = $this->makeRegistration();
        $this->admission((int) $a['id'], ['status' => 'approved', 'announcement_id' => $scheduled]);
        $this->admission((int) $b['id'], ['status' => 'published', 'announcement_id' => $visible]);
        db_connect()->table('registrations')->where('id', $b['id'])->update(['result_status' => 'published']);
        $admin = $this->staff('admin');

        $this->assertNotNull(model(AdmissionResultModel::class, false)->visibleForRegistration((int) $b['id']));

        $this->actingAs($admin)->post('admin/hasil-seleksi/buka', ['registration_id' => $a['id'], 'alasan' => 'Perlu dicek ulang']);
        $this->assertNull($this->resultOf((int) $a['id'])['announcement_id']);
        $this->assertNull($this->resultOf((int) $a['id'])['publish_at']);

        $this->actingAs($admin)->post('admin/hasil-seleksi/buka', ['registration_id' => $b['id'], 'alasan' => 'Perlu dicek ulang'])
            ->assertSessionHas('message', 'Hasil dibuka lagi dan kembali menjadi draf. Hasil ini tidak tampil bagi orang tua sampai disetujui lagi.');
        $this->assertSame($visible, (int) $this->resultOf((int) $b['id'])['announcement_id']);
        $this->assertNull(model(AdmissionResultModel::class, false)->visibleForRegistration((int) $b['id']));
        $this->assertSame('none', model(RegistrationModel::class, false)->find((int) $b['id'])['result_status']);

        // Approving it again shows it at once on the visible announcement.
        $this->actingAs($admin)->post('admin/hasil-seleksi/setujui', ['registration_ids' => [$b['id']]])
            ->assertSessionHas('message', 'Hasil 1 calon murid disetujui. 1 langsung tampil di pengumuman yang sudah tayang.');
        $this->assertSame('published', $this->resultOf((int) $b['id'])['status']);
        $this->assertSame('published', model(RegistrationModel::class, false)->find((int) $b['id'])['result_status']);
        $this->assertNotNull(model(AdmissionResultModel::class, false)->visibleForRegistration((int) $b['id']));
    }

    public function testAttachOnlyApprovedResultsToAScheduledAnnouncement(): void
    {
        $announcement = $this->announcement();
        $approved     = $this->makeRegistration();
        $draft        = $this->makeRegistration();
        $none         = $this->makeRegistration();
        $this->admission((int) $approved['id'], ['status' => 'approved', 'outcome' => 'diterima']);
        $this->admission((int) $draft['id']);
        $admin = $this->staff('admin');

        $this->actingAs($admin)->post('admin/hasil-seleksi/masukkan', ['registration_ids' => [$approved['id']]])
            ->assertSessionHas('errors', ['pengumuman_id' => 'Pilih pengumuman hasil.']);

        $this->actingAs($admin)->post('admin/hasil-seleksi/masukkan', ['pengumuman_id' => $announcement, 'registration_ids' => [$approved['id'], $draft['id'], $none['id']]])
            ->assertSessionHas('message', '1 hasil dimasukkan ke pengumuman. Hasil tampil saat pengumuman tayang. 2 dilewati.');

        $row = model(AnnouncementModel::class, false)->find($announcement);
        $this->assertSame($announcement, (int) $this->resultOf((int) $approved['id'])['announcement_id']);
        $this->assertSame($row['publish_at'], $this->resultOf((int) $approved['id'])['publish_at']);
        $this->assertNull($this->resultOf((int) $draft['id'])['announcement_id']);
        $this->assertSame(['registration_ids' => [(int) $approved['id'], (int) $draft['id'], (int) $none['id']]], AnnouncementModel::audience($row));
        $this->seeInDatabase('audit_logs', ['event' => 'result_attached', 'subject_id' => (string) $this->resultOf((int) $approved['id'])['id']]);

        // Not visible yet: the applicant sees nothing, the registration stays "none".
        $this->assertNull(model(AdmissionResultModel::class, false)->visibleForRegistration((int) $approved['id']));
        $this->assertSame('none', model(RegistrationModel::class, false)->find((int) $approved['id'])['result_status']);
    }

    public function testAttachToAVisibleAnnouncementByFilterShowsAndPublishesAtOnce(): void
    {
        $announcement = $this->announcement(['publish_at' => Time::now()->subMinutes(5)->toDateTimeString()]);
        $tahfidz      = $this->makeClassType(2, 'Kelas Tahfidz');
        $a            = $this->makeRegistration(['class_type_id' => $tahfidz]);
        $b            = $this->makeRegistration();
        $this->admission((int) $a['id'], ['status' => 'approved', 'outcome' => 'diterima', 'class_type_id' => $tahfidz]);
        $this->admission((int) $b['id'], ['status' => 'approved']);

        $this->actingAs($this->staff('admin'))->post('admin/hasil-seleksi/masukkan', ['pengumuman_id' => $announcement, 'semua' => '1', 'query' => 'filter[kelas]=' . $tahfidz . '&filter[hasil]=diterima'])
            ->assertSessionHas('message', '1 hasil dimasukkan ke pengumuman dan sekarang terlihat oleh orang tua.');

        $this->assertSame('published', $this->resultOf((int) $a['id'])['status']);
        $this->assertSame('published', model(RegistrationModel::class, false)->find((int) $a['id'])['result_status']);
        $this->assertNotNull(model(AdmissionResultModel::class, false)->visibleForRegistration((int) $a['id']));
        $this->assertNull($this->resultOf((int) $b['id'])['announcement_id']);
        $audience = AnnouncementModel::audience(model(AnnouncementModel::class, false)->find($announcement));
        ksort($audience); // MySQL JSON keeps its own key order.
        $this->assertSame(['class_type_id' => $tahfidz, 'outcome' => 'diterima'], $audience);
        $this->seeInDatabase('audit_logs', ['event' => 'result_published', 'subject_id' => (string) $this->resultOf((int) $a['id'])['id']]);
    }

    public function testShownResultsAreNotMovedAndOtherAnnouncementsAreRefused(): void
    {
        $visible = $this->announcement(['publish_at' => Time::now()->subHours(1)->toDateTimeString()]);
        $later   = $this->announcement();
        $general = $this->announcement(['kind' => 'general']);
        $old     = $this->announcement(['academic_year_id' => $this->makeAcademicYear('2026/2027')]);
        $reg     = $this->makeRegistration();
        $this->admission((int) $reg['id'], ['status' => 'approved', 'announcement_id' => $visible]);
        $admin = $this->staff('admin');

        $this->actingAs($admin)->post('admin/hasil-seleksi/masukkan', ['pengumuman_id' => $later, 'registration_ids' => [$reg['id']]])
            ->assertSessionHas('warning');
        $this->assertSame($visible, (int) $this->resultOf((int) $reg['id'])['announcement_id']);

        foreach ([$general, $old, 9999] as $id) {
            $this->actingAs($admin)->post('admin/hasil-seleksi/masukkan', ['pengumuman_id' => $id, 'registration_ids' => [$reg['id']]])
                ->assertSessionHas('error', 'Pengumuman hasil tidak ditemukan.');
        }
    }
}
