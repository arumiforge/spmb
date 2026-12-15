<?php

declare(strict_types=1);

use CodeIgniter\I18n\Time;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;
use Config\Services;
use Modules\Pengumuman\Database\Seeds\DemoAnnouncementSeeder;
use Modules\Pengumuman\Models\AnnouncementModel;
use Modules\Pengumuman\Services\AnnouncementPresenter;
use Modules\Pengumuman\Services\AnnouncementService;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * Admin pages of announcements (overhaul stage 13, D-124, D-156): roles (pengumuman.kelola / pengumuman.setujui are
 * Admin Sekolah and Super Admin only, D-130), the list with the state worked out at query time, write and edit
 * (slug from the title, unique; editing an approved one sends it back to draft), delete only drafts, approve with a
 * publish time, return to draft with a reason, publish now, and the audit rows of every step.
 *
 * @internal
 */
final class PengumumanAdminTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use RegistrationFixtures;

    protected $namespace;
    protected $refresh = true;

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
        Services::resetSingle('audit');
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
        static $n = 0;
        $n++;

        return (int) model(AnnouncementModel::class, false)->insert($overrides + [
            'academic_year_id' => $this->currentYearId(),
            'kind'             => 'general',
            'slug'             => 'pengumuman-uji-' . $n,
            'title'            => 'Pengumuman uji ' . $n,
            'body'             => 'Isi pengumuman uji.',
            'status'           => 'draft',
        ]);
    }

    private function row(int $id): array
    {
        return model(AnnouncementModel::class, false)->withDeleted()->find($id);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function auditRows(int $id, ?string $event = null): array
    {
        $query = db_connect()->table('audit_logs')->where('subject_type', 'announcements')->where('subject_id', (string) $id);

        if ($event !== null) {
            $query->where('event', $event);
        }

        return $query->orderBy('id')->get()->getResultArray();
    }

    public function testRolesAndGuests(): void
    {
        $id     = $this->announcement();
        $routes = [
            ['get', 'admin/pengumuman'],
            ['get', 'admin/pengumuman/tambah'],
            ['post', 'admin/pengumuman/tambah'],
            ['get', 'admin/pengumuman/' . $id],
            ['get', 'admin/pengumuman/' . $id . '/ubah'],
            ['post', 'admin/pengumuman/' . $id . '/ubah'],
            ['post', 'admin/pengumuman/' . $id . '/hapus'],
            ['post', 'admin/pengumuman/' . $id . '/setujui'],
            ['post', 'admin/pengumuman/' . $id . '/kembalikan'],
            ['post', 'admin/pengumuman/' . $id . '/terbitkan'],
        ];
        $denied = [$this->staff('panitia'), $this->staff('petugas_tes'), $this->staff('pimpinan')];

        foreach ($routes as [$method, $url]) {
            $this->fresh();
            $this->{$method}($url)->assertRedirectTo(site_url('masuk'));

            foreach ($denied as $user) {
                $this->fresh();
                $this->actingAs($user)->{$method}($url)->assertRedirectTo(site_url('admin/akses-ditolak'));
            }
        }

        // Nothing changed through the denied requests.
        $this->assertSame('draft', $this->row($id)['status']);
        $this->assertNull($this->row($id)['deleted_at']);

        foreach (['admin', 'superadmin'] as $group) {
            $user = $this->staff($group);

            foreach (['admin/pengumuman', 'admin/pengumuman/tambah', 'admin/pengumuman/' . $id, 'admin/pengumuman/' . $id . '/ubah'] as $url) {
                $this->fresh();
                $this->actingAs($user)->get($url)->assertOK();
            }
        }
    }

    public function testListShowsTheStateFromThePublishTime(): void
    {
        $past   = Time::now()->subHours(2)->toDateTimeString();
        $future = Time::now()->addDays(3)->toDateTimeString();
        $wave   = $this->makeWave();

        $draft     = $this->announcement(['title' => 'Draf jadwal tes', 'publish_at' => $future]);
        $scheduled = $this->announcement(['title' => 'Jadwal daftar ulang', 'status' => 'approved', 'publish_at' => $future, 'wave_id' => $wave]);
        $live      = $this->announcement(['title' => 'Tes dimulai', 'status' => 'approved', 'publish_at' => $past, 'kind' => 'result']);
        $marked    = $this->announcement(['title' => 'Sudah terbit', 'status' => 'published', 'publish_at' => $past, 'published_at' => $past]);
        $deleted   = $this->announcement(['title' => 'Draf terhapus']);
        model(AnnouncementModel::class, false)->delete($deleted);
        $otherYear = $this->makeAcademicYear('2030/2031');
        $this->announcement(['title' => 'Tahun lain', 'academic_year_id' => $otherYear]);

        $admin = $this->staff('admin');

        $this->assertInertia($this->actingAs($admin)->get('admin/pengumuman'), 'Pengumuman/Pengumuman', function (array $props) use ($draft, $scheduled, $live, $marked, $future, $past): void {
            $rows = array_column($props['announcements']['data'], null, 'id');
            $this->assertEqualsCanonicalizing([$draft, $scheduled, $live, $marked], array_map('intval', array_keys($rows)));
            $this->assertSame('draft', $rows[$draft]['state']);
            $this->assertSame('draft', $rows[$draft]['statusCode']);
            $this->assertSame('Usulan: ' . tanggal_indo($future, true), $rows[$draft]['publishLabel']);
            $this->assertSame('scheduled', $rows[$scheduled]['state']);
            $this->assertSame('approved', $rows[$scheduled]['statusCode']);
            $this->assertSame('Terjadwal ' . tanggal_indo($future, true), $rows[$scheduled]['publishLabel']);
            $this->assertSame('Gelombang 1', $rows[$scheduled]['wave']);
            // Approved and past its publish time: live, although the hourly job has not marked it yet.
            $this->assertSame('live', $rows[$live]['state']);
            $this->assertSame('published', $rows[$live]['statusCode']);
            $this->assertSame('Tayang sejak ' . tanggal_indo($past, true), $rows[$live]['publishLabel']);
            $this->assertSame('live', $rows[$marked]['state']);
            $this->assertTrue($props['canApprove']);
            $this->assertSame('Draf', $props['t']['Status']['announcement']['draft']);
        });

        $ids = fn (string $query): array => array_map('intval', array_column($this->inertiaPage($this->actingAs($admin)->get('admin/pengumuman?' . $query))['props']['announcements']['data'], 'id'));

        $this->assertSame([$draft], $ids('filter[status]=draf'));
        $this->assertSame([$scheduled], $ids('filter[status]=terjadwal'));
        $this->assertEqualsCanonicalizing([$live, $marked], $ids('filter[status]=tayang'));
        $this->assertSame([$live], $ids('filter[jenis]=hasil'));
        $this->assertSame([$scheduled], $ids('filter[gelombang]=' . $wave));
        $this->assertEqualsCanonicalizing([$draft, $live, $marked], $ids('filter[gelombang]=tanpa'));
        $this->assertSame([$scheduled], $ids('q=daftar+ulang'));
        $this->assertSame(['Tahun lain'], array_column($this->inertiaPage($this->actingAs($admin)->get('admin/pengumuman?tahun=' . $otherYear))['props']['announcements']['data'], 'title'));
    }

    public function testWriterCreatesADraftWithAUniqueSlugAndAudit(): void
    {
        $admin = $this->staff('admin');
        $wave  = $this->makeWave();

        $this->actingAs($admin)->post('admin/pengumuman/tambah', [
            'kind'       => 'general',
            'wave_id'    => (string) $wave,
            'title'      => 'Jadwal Tes Gelombang 1',
            'body'       => "Tes dimulai pukul **08.00**.\n- Bawa kartu",
            'publish_at' => '2027-01-05T08:00',
        ])->assertRedirect();

        $row = model(AnnouncementModel::class, false)->where('title', 'Jadwal Tes Gelombang 1')->first();
        $this->assertNotNull($row);
        $this->assertSame('jadwal-tes-gelombang-1', $row['slug']);
        $this->assertSame('draft', $row['status']);
        $this->assertSame('2027-01-05 08:00:00', $row['publish_at']);
        $this->assertSame($wave, (int) $row['wave_id']);
        $this->assertSame((int) $admin->id, (int) $row['created_by']);
        $this->assertSame($this->currentYearId(), (int) $row['academic_year_id']);
        $this->assertCount(1, $this->auditRows((int) $row['id'], 'created'));
        $this->assertSame(lang('Pengumuman.created', ['Jadwal Tes Gelombang 1']), session('message'));

        // The same title again (also after the first is deleted) gets its own address.
        $this->fresh();
        $this->actingAs($admin)->post('admin/pengumuman/tambah', ['kind' => 'general', 'title' => 'Jadwal tes gelombang 1', 'body' => 'Isi kedua.'])->assertRedirect();
        model(AnnouncementModel::class, false)->delete((int) $row['id']);
        $this->fresh();
        $this->actingAs($admin)->post('admin/pengumuman/tambah', ['kind' => 'general', 'title' => 'Jadwal tes gelombang 1!', 'body' => 'Isi ketiga.'])->assertRedirect();

        $slugs = array_column(model(AnnouncementModel::class, false)->withDeleted()->orderBy('id')->findAll(), 'slug');
        $this->assertSame(['jadwal-tes-gelombang-1', 'jadwal-tes-gelombang-1-2', 'jadwal-tes-gelombang-1-3'], $slugs);

        $service = new AnnouncementService();
        $this->assertSame('pengumuman', $service->uniqueSlug('!!!'));
        $this->assertSame('pengumuman-2027', $service->uniqueSlug('2027'));
        $this->assertSame('pengumuman-hasil-seleksi', $service->uniqueSlug('Pengumuman Hasil Seleksi'));
    }

    public function testFormChecksTheInput(): void
    {
        $admin     = $this->staff('admin');
        $otherYear = $this->makeAcademicYear('2030/2031');
        $foreign   = $this->makeWave(['academic_year_id' => $otherYear]);

        $this->actingAs($admin)->post('admin/pengumuman/tambah', [
            'kind'       => 'lain',
            'wave_id'    => (string) $foreign,
            'title'      => str_repeat('a', 201),
            'body'       => '',
            'publish_at' => '2027-02-31T08:00',
        ])->assertRedirect();

        $errors = session('errors');
        $this->assertSame(lang('Pengumuman.kindInvalid'), $errors['kind']);
        $this->assertSame(lang('Pengumuman.titleTooLong', [200]), $errors['title']);
        $this->assertSame(lang('Pengumuman.bodyRequired'), $errors['body']);
        $this->assertSame(lang('Pengumuman.waveInvalid'), $errors['wave_id']);
        $this->assertSame(lang('Pengumuman.publishAtInvalid'), $errors['publish_at']);
        $this->assertSame(0, model(AnnouncementModel::class, false)->countAllResults());

        $this->fresh();
        $this->actingAs($admin)->post('admin/pengumuman/tambah', ['kind' => 'general', 'title' => '', 'body' => 'Isi'])->assertRedirect();
        $this->assertSame(lang('Pengumuman.titleRequired'), session('errors')['title']);
    }

    public function testEditingAnApprovedAnnouncementSendsItBackToDraft(): void
    {
        $admin = $this->staff('admin');
        $past  = Time::now()->subHours(1)->toDateTimeString();
        $id    = $this->announcement(['title' => 'Info daftar ulang', 'slug' => 'info-daftar-ulang', 'status' => 'approved', 'approved_by' => $admin->id, 'approved_at' => $past, 'publish_at' => $past]);

        $this->assertInertia($this->actingAs($admin)->get('admin/pengumuman/' . $id . '/ubah'), 'Pengumuman/PengumumanForm', function (array $props): void {
            $this->assertSame('live', $props['editing']['state']);
            $this->assertSame('Info daftar ulang', $props['values']['title']);
        });

        // Saving the same values changes nothing.
        $this->fresh();
        $this->actingAs($admin)->post('admin/pengumuman/' . $id . '/ubah', ['kind' => 'general', 'title' => 'Info daftar ulang', 'body' => 'Isi pengumuman uji.', 'publish_at' => str_replace(' ', 'T', substr($past, 0, 16))]);
        $this->assertSame(lang('Pengumuman.unchanged'), session('message'));
        $this->assertSame('approved', $this->row($id)['status']);

        $this->fresh();
        $this->actingAs($admin)->post('admin/pengumuman/' . $id . '/ubah', ['kind' => 'general', 'title' => 'Info daftar ulang terbaru', 'body' => 'Isi baru.', 'publish_at' => ''])->assertRedirectTo(site_url('admin/pengumuman/' . $id));

        $row = $this->row($id);
        $this->assertSame('draft', $row['status']);
        $this->assertNull($row['approved_by']);
        $this->assertNull($row['approved_at']);
        // It was on the website, so its address stays.
        $this->assertSame('info-daftar-ulang', $row['slug']);
        $this->assertSame(lang('Pengumuman.savedReturned', ['Info daftar ulang terbaru']), session('message'));
        $this->assertNull(model(AnnouncementModel::class, false)->findVisibleBySlug('info-daftar-ulang'));

        $audit = $this->auditRows($id, 'updated');
        $this->assertCount(1, $audit);
        $this->assertSame(lang('Pengumuman.audit.editedBackToDraft'), $audit[0]['description']);
        $this->assertSame('draft', json_decode((string) $audit[0]['new_values'], true)['status']);

        // A draft that was never public follows its new title.
        $this->fresh();
        $this->actingAs($admin)->post('admin/pengumuman/' . $id . '/ubah', ['kind' => 'general', 'title' => 'Info daftar ulang terbaru', 'body' => 'Isi lebih baru.']);
        $this->assertSame(lang('Pengumuman.saved', ['Info daftar ulang terbaru']), session('message'));
        $draft = $this->announcement(['title' => 'Judul lama', 'slug' => 'judul-lama']);
        $this->fresh();
        $this->actingAs($admin)->post('admin/pengumuman/' . $draft . '/ubah', ['kind' => 'result', 'title' => 'Judul baru', 'body' => 'Isi.']);
        $this->assertSame('judul-baru', $this->row($draft)['slug']);
        $this->assertSame('result', $this->row($draft)['kind']);
    }

    public function testApproveReturnAndPublishNow(): void
    {
        $admin  = $this->staff('admin');
        $id     = $this->announcement(['title' => 'Jadwal tes', 'slug' => 'jadwal-tes']);
        $future = Time::now()->addDays(2)->setSecond(0);

        $this->assertInertia($this->actingAs($admin)->get('admin/pengumuman/' . $id), 'Pengumuman/PengumumanDetail', function (array $props) use ($id): void {
            $this->assertSame('draft', $props['announcement']['state']);
            $this->assertSame(site_url('admin/pengumuman/' . $id . '/setujui'), $props['links']['approve']);
            $this->assertNull($props['links']['return']);
            $this->assertNotNull($props['links']['delete']);
            $this->assertNull($props['links']['public']);
            $this->assertNull($props['links']['hasilSeleksi']);
            $this->assertSame('<p>Isi pengumuman uji.</p>', trim($props['announcement']['versions'][0]['html']));
        });

        // A broken time is refused.
        $this->fresh();
        $this->actingAs($admin)->post('admin/pengumuman/' . $id . '/setujui', ['publish_at' => 'besok'])->assertRedirectTo(site_url('admin/pengumuman/' . $id));
        $this->assertSame(lang('Pengumuman.publishAtInvalid'), session('errors')['publish_at']);
        $this->assertSame('draft', $this->row($id)['status']);

        // Approve for later: scheduled, not visible.
        $this->fresh();
        $this->actingAs($admin)->post('admin/pengumuman/' . $id . '/setujui', ['publish_at' => $future->format('Y-m-d\TH:i')])->assertRedirectTo(site_url('admin/pengumuman/' . $id));
        $row = $this->row($id);
        $this->assertSame('approved', $row['status']);
        $this->assertSame($future->toDateTimeString(), $row['publish_at']);
        $this->assertSame((int) $admin->id, (int) $row['approved_by']);
        $this->assertNotNull($row['approved_at']);
        $this->assertNull(model(AnnouncementModel::class, false)->findVisibleBySlug('jadwal-tes'));
        $this->assertSame(lang('Pengumuman.approvedLater', ['Jadwal tes', tanggal_indo($future->toDateTimeString(), true)]), session('message'));
        $this->assertCount(1, $this->auditRows($id, 'announcement_approved'));

        $this->fresh();
        $this->assertInertia($this->actingAs($admin)->get('admin/pengumuman/' . $id), 'Pengumuman/PengumumanDetail', function (array $props): void {
            $this->assertSame('scheduled', $props['announcement']['state']);
            $this->assertNull($props['links']['approve']);
            $this->assertNull($props['links']['delete']);
            $this->assertNotNull($props['links']['return']);
            $this->assertNotNull($props['links']['publish']);
        });

        // Approving twice is refused; deleting an approved one too.
        $this->fresh();
        $this->actingAs($admin)->post('admin/pengumuman/' . $id . '/setujui', ['publish_at' => '']);
        $this->assertSame(lang('Pengumuman.approveOnlyDraft'), session('error'));
        $this->fresh();
        $this->actingAs($admin)->post('admin/pengumuman/' . $id . '/hapus');
        $this->assertSame(lang('Pengumuman.deleteOnlyDraft'), session('error'));
        $this->assertNull($this->row($id)['deleted_at']);

        // Return needs a reason.
        $this->fresh();
        $this->actingAs($admin)->post('admin/pengumuman/' . $id . '/kembalikan', ['alasan' => 'ok']);
        $this->assertSame(lang('Pengumuman.reasonRequired', [5]), session('errors')['alasan']);
        $this->assertSame('approved', $this->row($id)['status']);

        $this->fresh();
        $this->actingAs($admin)->post('admin/pengumuman/' . $id . '/kembalikan', ['alasan' => 'Tanggal tes masih salah'])->assertRedirectTo(site_url('admin/pengumuman/' . $id));
        $row = $this->row($id);
        $this->assertSame('draft', $row['status']);
        $this->assertNull($row['approved_by']);
        $returned = $this->auditRows($id, 'announcement_returned');
        $this->assertCount(1, $returned);
        $this->assertSame('Tanggal tes masih salah', $returned[0]['description']);
        $this->assertSame('Tanggal tes masih salah', json_decode((string) $returned[0]['new_values'], true)['reason']);

        // Publish now straight from draft: approved, visible now and marked published.
        $this->fresh();
        $this->actingAs($admin)->post('admin/pengumuman/' . $id . '/terbitkan')->assertRedirectTo(site_url('admin/pengumuman/' . $id));
        $row = $this->row($id);
        $this->assertSame('published', $row['status']);
        $this->assertNotNull($row['published_at']);
        $this->assertLessThanOrEqual(Time::now()->toDateTimeString(), $row['publish_at']);
        $this->assertNotNull(model(AnnouncementModel::class, false)->findVisibleBySlug('jadwal-tes'));
        $this->assertCount(2, $this->auditRows($id, 'announcement_approved'));
        $this->assertCount(1, $this->auditRows($id, 'announcement_published'));
        $this->assertSame(lang('Pengumuman.published', ['Jadwal tes']), session('message'));

        $this->fresh();
        $this->actingAs($admin)->post('admin/pengumuman/' . $id . '/terbitkan');
        $this->assertSame(lang('Pengumuman.alreadyPublished'), session('error'));

        $this->fresh();
        $this->assertInertia($this->actingAs($admin)->get('admin/pengumuman/' . $id), 'Pengumuman/PengumumanDetail', function (array $props): void {
            $this->assertSame('live', $props['announcement']['state']);
            $this->assertSame(site_url('pengumuman/jadwal-tes'), $props['links']['public']);
            $this->assertNull($props['links']['publish']);
        });
    }

    public function testPublishNowBringsAScheduledTimeForward(): void
    {
        $admin = $this->staff('superadmin');
        $id    = $this->announcement(['status' => 'approved', 'publish_at' => Time::now()->addDays(5)->toDateTimeString(), 'kind' => 'result']);

        $this->assertInertia($this->actingAs($admin)->get('admin/pengumuman/' . $id), 'Pengumuman/PengumumanDetail', function (array $props): void {
            $this->assertSame(site_url('admin/hasil-seleksi'), $props['links']['hasilSeleksi']);
        });

        $this->fresh();
        $this->actingAs($admin)->post('admin/pengumuman/' . $id . '/terbitkan')->assertRedirect();
        $row = $this->row($id);
        $this->assertSame('published', $row['status']);
        $this->assertLessThanOrEqual(Time::now()->toDateTimeString(), $row['publish_at']);
        $this->assertCount(0, $this->auditRows($id, 'announcement_approved'));
    }

    public function testApprovingWithAPastTimeShowsItNow(): void
    {
        $admin = $this->staff('admin');
        $id    = $this->announcement();

        $this->actingAs($admin)->post('admin/pengumuman/' . $id . '/setujui', ['publish_at' => '2020-01-01T08:00']);
        $row = $this->row($id);
        $this->assertSame('approved', $row['status']);
        $this->assertGreaterThan('2020-01-01 08:00:00', $row['publish_at']);
        $this->assertTrue(AnnouncementModel::isVisible($row));
        $this->assertSame(lang('Pengumuman.approvedNow', [$row['title']]), session('message'));
    }

    public function testOnlyDraftsAreDeletedSoftly(): void
    {
        $admin = $this->staff('admin');
        $id    = $this->announcement(['title' => 'Draf lama']);

        $this->actingAs($admin)->post('admin/pengumuman/' . $id . '/hapus')->assertRedirectTo(site_url('admin/pengumuman?tahun=' . $this->currentYearId()));
        $this->assertNotNull($this->row($id)['deleted_at']);
        $this->assertSame(lang('Pengumuman.deleted', ['Draf lama']), session('message'));
        $this->assertCount(1, $this->auditRows($id, 'deleted'));

        $this->fresh();
        $this->actingAs($admin)->get('admin/pengumuman/' . $id)->assertStatus(404);
    }

    public function testDemoSeederIsIdempotent(): void
    {
        $seeder = Database::seeder();
        $seeder->setSilent(true)->call(DemoAnnouncementSeeder::class);
        $seeder->call(DemoAnnouncementSeeder::class);

        $rows = model(AnnouncementModel::class, false)->orderBy('id')->findAll();
        $this->assertCount(4, $rows);
        $states = array_map(static fn (array $row): string => AnnouncementPresenter::state($row), $rows);
        $this->assertSame(['live', 'live', 'scheduled', 'draft'], $states);
        $this->assertCount(2, model(AnnouncementModel::class, false)->visible()->findAll());
    }
}
