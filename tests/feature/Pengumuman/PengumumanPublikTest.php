<?php

declare(strict_types=1);

use App\Libraries\ModuleRegistry;
use CodeIgniter\I18n\Time;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;
use Modules\Pengumuman\Models\AnnouncementModel;
use Modules\Pengumuman\Services\AnnouncementPresenter;
use Modules\Situs\Libraries\FooterLinks;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * Public announcements (overhaul stage 13, D-124, D-156): /pengumuman and /pengumuman/<slug> in Indonesian,
 * English and Arabic (server-rendered head: lang/dir, robots, hreflang, canonical), newest first with pages, the
 * menu and footer link only while an announcement is visible, and no leak of drafts, scheduled or deleted ones
 * anywhere (list, detail, menu, footer, home page). Module off → 404.
 *
 * @internal
 */
final class PengumumanPublikTest extends CIUnitTestCase
{
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use RegistrationFixtures;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        Services::resetSingle('modules');
        Services::resetSingle('routes');
        Services::resetSingle('router');
        service('routes')->loadRoutes();
    }

    protected function tearDown(): void
    {
        setting()->forget('Situs.footerLinks');
        Services::resetSingle('modules');
        Services::resetSingle('routes');
        Services::resetSingle('router');
        parent::tearDown();
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function announcement(string $slug, array $overrides = []): int
    {
        return (int) model(AnnouncementModel::class, false)->insert($overrides + [
            'academic_year_id' => $this->currentYearId(),
            'kind'             => 'general',
            'slug'             => $slug,
            'title'            => 'Judul ' . $slug,
            'body'             => 'Isi ' . $slug . '.',
            'status'           => 'approved',
            'publish_at'       => Time::now()->subHours(1)->toDateTimeString(),
        ]);
    }

    /**
     * Visible, scheduled, draft (with a past time) and deleted announcements.
     */
    private function mixed(): void
    {
        $this->announcement('tampil', ['title' => 'Jadwal tes gelombang 1', 'body' => "Tes mulai **08.00**.\n<script>alert(1)</script>", 'title_en' => 'Test schedule for round 1', 'body_en' => 'The test starts at 08:00.', 'publish_at' => Time::now()->subDays(2)->toDateTimeString()]);
        $this->announcement('hasil-gelombang-1', ['kind' => 'result', 'status' => 'published', 'title' => 'Hasil seleksi gelombang 1', 'body' => 'Hasil seleksi gelombang 1 sudah bisa dilihat di halaman Cek Status.', 'published_at' => Time::now()->subHours(1)->toDateTimeString()]);
        $this->announcement('nanti', ['title' => 'Rahasia terjadwal', 'publish_at' => Time::now()->addHours(3)->toDateTimeString()]);
        $this->announcement('draf', ['title' => 'Rahasia draf', 'status' => 'draft']);
        $this->announcement('tanpa-waktu', ['title' => 'Rahasia tanpa waktu', 'publish_at' => null]);
        $deleted = $this->announcement('terhapus', ['title' => 'Rahasia terhapus']);
        model(AnnouncementModel::class, false)->delete($deleted);
    }

    /**
     * Menu and footer links of a public page.
     *
     * @param array<string, mixed> $props
     *
     * @return list<string>
     */
    private static function chromeLinks(array $props): array
    {
        return [...array_column($props['site']['nav'], 'url'), ...array_column($props['site']['footerLinks'], 'href')];
    }

    public function testListShowsOnlyVisibleAnnouncementsNewestFirst(): void
    {
        $this->mixed();

        $result = $this->get('pengumuman');
        $result->assertOK();
        $this->assertInertia($result, 'Pengumuman/PublikPengumuman', function (array $props): void {
            $this->assertSame(['hasil-gelombang-1', 'tampil'], array_column($props['announcements'], 'slug'));
            $this->assertSame(['result', 'general'], array_column($props['announcements'], 'kind'));
            $this->assertSame('Tes mulai 08.00. alert(1)', $props['announcements'][1]['excerpt']);
            $this->assertSame(site_url('pengumuman/tampil'), $props['announcements'][1]['url']);
            $this->assertSame(1, $props['pagination']['lastPage']);
            $this->assertContains(site_url('pengumuman'), array_column($props['site']['nav'], 'url'));
            $this->assertContains(site_url('pengumuman'), array_column($props['site']['footerLinks'], 'href'));
            $this->assertSame('Pengumuman', $props['t']['PengumumanPublik']['title']);
            $this->assertArrayNotHasKey('Pengumuman', $props['t']);
        });

        $body = (string) $result->getBody();
        $this->assertStringContainsString('<meta name="robots" content="index, follow">', $body);
        $this->assertStringContainsString('<link rel="alternate" hreflang="en" href="' . base_url('en/pengumuman') . '">', $body);
        $this->assertStringContainsString('<link rel="alternate" hreflang="ar" href="' . base_url('ar/pengumuman') . '">', $body);
        $this->assertStringContainsString('<link rel="canonical" href="' . base_url('pengumuman') . '">', $body);
        $this->assertStringContainsString('<html lang="id" dir="ltr"', $body);

        foreach (['Rahasia', 'pengumuman/nanti', 'pengumuman/draf', 'pengumuman/tanpa-waktu', 'pengumuman/terhapus'] as $secret) {
            $this->assertStringNotContainsString($secret, $body);
        }
    }

    public function testDetailInThreeLanguagesWithSafeHtml(): void
    {
        $this->mixed();

        $result = $this->get('pengumuman/tampil');
        $this->assertInertia($result, 'Pengumuman/PublikPengumumanDetail', function (array $props): void {
            $this->assertSame('Jadwal tes gelombang 1', $props['announcement']['title']);
            $this->assertStringContainsString('<strong>08.00</strong>', $props['announcement']['html']);
            $this->assertStringNotContainsString('<script', $props['announcement']['html']);
            $this->assertSame(site_url('pengumuman'), $props['links']['list']);
        });
        $this->assertStringContainsString('<title>Jadwal tes gelombang 1 &middot; ', (string) $result->getBody());

        $en = $this->get('en/pengumuman/tampil');
        $this->assertInertia($en, 'Pengumuman/PublikPengumumanDetail', function (array $props): void {
            $this->assertSame('en', $props['locale']);
            $this->assertSame('Test schedule for round 1', $props['announcement']['title']);
            $this->assertStringContainsString('The test starts at 08:00.', $props['announcement']['html']);
            $this->assertSame(base_url('en/pengumuman'), $props['links']['list']);
            $this->assertSame('Announcements', $props['t']['PengumumanPublik']['title']);
        });
        $this->assertStringContainsString('<html lang="en" dir="ltr"', (string) $en->getBody());

        $ar = $this->get('ar/pengumuman/hasil-gelombang-1');
        $this->assertInertia($ar, 'Pengumuman/PublikPengumumanDetail', function (array $props): void {
            $this->assertSame('rtl', $props['dir']);
            // Untranslated: the Indonesian text.
            $this->assertSame('Hasil seleksi gelombang 1', $props['announcement']['title']);
            $this->assertSame('result', $props['announcement']['kind']);
            $this->assertSame(base_url('ar/cek-status'), $props['links']['checkStatus']);
        });
        $this->assertStringContainsString('<html lang="ar" dir="rtl"', (string) $ar->getBody());

        $this->assertInertia($this->get('ar/pengumuman'), 'Pengumuman/PublikPengumuman', function (array $props): void {
            $this->assertSame(['hasil-gelombang-1', 'tampil'], array_column($props['announcements'], 'slug'));
            $this->assertSame('الإعلانات', $props['t']['PengumumanPublik']['title']);
        });
    }

    public function testHiddenAnnouncementsAnswer404InEveryLanguage(): void
    {
        $this->mixed();

        foreach (['nanti', 'draf', 'tanpa-waktu', 'terhapus', 'tidak-ada'] as $slug) {
            foreach (['', 'en/', 'ar/'] as $prefix) {
                $this->get($prefix . 'pengumuman/' . $slug)->assertStatus(404);
            }
        }

        // A page beyond the last one does not exist either.
        $this->get('pengumuman?halaman=2')->assertStatus(404);
    }

    public function testScheduledAnnouncementAppearsWhenItsTimeComes(): void
    {
        $this->announcement('nanti', ['title' => 'Info daftar ulang', 'publish_at' => '2027-01-05 08:00:00']);

        Time::setTestNow('2027-01-05 07:59:00', 'Asia/Jakarta');

        try {
            $this->get('pengumuman/nanti')->assertStatus(404);
            $this->assertInertia($this->get('pengumuman'), 'Pengumuman/PublikPengumuman', function (array $props): void {
                $this->assertSame([], $props['announcements']);
                $this->assertNotContains(site_url('pengumuman'), self::chromeLinks($props));
            });

            Time::setTestNow('2027-01-05 08:00:00', 'Asia/Jakarta');
            $this->get('pengumuman/nanti')->assertOK();
            $this->assertInertia($this->get('en/pengumuman'), 'Pengumuman/PublikPengumuman', function (array $props): void {
                $this->assertSame(['nanti'], array_column($props['announcements'], 'slug'));
                $this->assertSame('Announcements', array_column($props['site']['nav'], 'label', 'url')[base_url('en/pengumuman')]);
            });
        } finally {
            Time::setTestNow();
        }
    }

    public function testMenuAndFooterLinkOnlyWhileSomethingIsVisible(): void
    {
        $this->announcement('draf', ['status' => 'draft']);
        $this->announcement('nanti', ['publish_at' => Time::now()->addDays(1)->toDateTimeString()]);

        $this->assertInertia($this->get('/'), 'Situs/Beranda', function (array $props): void {
            $this->assertNotContains(site_url('pengumuman'), self::chromeLinks($props));
            $this->assertStringNotContainsString('pengumuman/', json_encode($props, JSON_UNESCAPED_SLASHES));
        });

        // A school-made footer link to /pengumuman hides too while nothing is visible.
        setting('Situs.footerLinks', json_encode([['label' => 'Kabar', 'url' => '/pengumuman', 'active' => true]]));
        $this->assertSame([], FooterLinks::visible(public_nav()));

        $this->announcement('tampil');
        $this->assertSame([['label' => 'Kabar', 'href' => site_url('pengumuman'), 'external' => false]], FooterLinks::visible(public_nav()));

        setting()->forget('Situs.footerLinks');
        $this->assertInertia($this->get('jadwal'), 'Situs/Jadwal', function (array $props): void {
            $this->assertContains(site_url('pengumuman'), array_column($props['site']['nav'], 'url'));
            $footer = array_column($props['site']['footerLinks'], 'label', 'href');
            $this->assertSame('Pengumuman', $footer[site_url('pengumuman')]);
            $this->assertCount(1, array_keys(array_column($props['site']['footerLinks'], 'href'), site_url('pengumuman'), true));
        });
    }

    public function testEmptyListShowsNoMenuLink(): void
    {
        $this->assertInertia($this->get('pengumuman'), 'Pengumuman/PublikPengumuman', function (array $props): void {
            $this->assertSame([], $props['announcements']);
            $this->assertSame(1, $props['pagination']['lastPage']);
            $this->assertNotContains(site_url('pengumuman'), self::chromeLinks($props));
        });
    }

    public function testPagesOfTenNewestFirst(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            $this->announcement('info-' . $i, ['publish_at' => Time::now()->subHours(30 - $i)->toDateTimeString()]);
        }

        $this->assertInertia($this->get('pengumuman'), 'Pengumuman/PublikPengumuman', function (array $props): void {
            $this->assertCount(10, $props['announcements']);
            $this->assertSame('info-12', $props['announcements'][0]['slug']);
            $this->assertSame(['page' => 1, 'lastPage' => 2, 'total' => 12, 'previous' => null, 'next' => site_url('pengumuman') . '?halaman=2'], $props['pagination']);
        });

        $this->assertInertia($this->get('en/pengumuman?halaman=2'), 'Pengumuman/PublikPengumuman', function (array $props): void {
            $this->assertSame(['info-2', 'info-1'], array_column($props['announcements'], 'slug'));
            $this->assertSame(base_url('en/pengumuman'), $props['pagination']['previous']);
            $this->assertNull($props['pagination']['next']);
        });
    }

    public function testSwitchedOffModuleAnswers404(): void
    {
        $this->announcement('tampil');
        Services::injectMock('modules', new ModuleRegistry(APPPATH . 'Modules', config('Features')->core, ['Pengumuman']));
        Services::resetSingle('routes');
        Services::resetSingle('router');

        foreach (['pengumuman', 'pengumuman/tampil', 'en/pengumuman', 'ar/pengumuman/tampil'] as $url) {
            $this->get($url)->assertStatus(404);
        }

        $this->assertInertia($this->get('/'), 'Situs/Beranda', function (array $props): void {
            $this->assertNotContains(site_url('pengumuman'), self::chromeLinks($props));
        });
    }

    public function testExcerptReadsAsOnePlainSentence(): void
    {
        $markdown = "Siapkan berkas berikut:\n\n- Kartu Keluarga\n- Akta kelahiran.\n\nDaftar lewat [situs](https://contoh.test). **Penting**: datang pagi.";

        $this->assertSame(
            'Siapkan berkas berikut: Kartu Keluarga, Akta kelahiran. Daftar lewat situs. Penting: datang pagi.',
            AnnouncementPresenter::excerpt($markdown),
        );
        $this->assertSame(20, mb_strlen(AnnouncementPresenter::excerpt(str_repeat('kata ', 30), 20)));
    }
}
