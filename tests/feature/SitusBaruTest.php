<?php

declare(strict_types=1);

use App\Libraries\ModuleRegistry;
use CodeIgniter\I18n\Time;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;
use Modules\Situs\Models\SiteNewsModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;

/**
 * The React home page preview at /baru (D-142): open to guests, in the three website languages, with the
 * public chrome (PublicProps) and the shell's language files; the old home at "/" is untouched.
 *
 * @internal
 */
final class SitusBaruTest extends CIUnitTestCase
{
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        Time::setTestNow('2027-01-10 09:00:00', 'Asia/Jakarta');
        service('routes')->loadRoutes();
    }

    protected function tearDown(): void
    {
        foreach (['Situs.newsEnabled', 'Situs.popupEnabled', 'Situs.popupTitle', 'School.languageAr', 'School.motto', 'School.socialInstagram'] as $key) {
            setting()->forget($key);
        }

        Time::setTestNow();
        Services::resetSingle('modules');
        Services::resetSingle('routes');
        Services::resetSingle('router');
        parent::tearDown();
    }

    public function testGuestsSeeTheReactHomePage(): void
    {
        setting('School.motto', 'Berilmu dan berakhlak');
        setting('School.socialInstagram', 'https://instagram.com/sekolah');

        $result = $this->get('baru');

        $this->assertInertia($result, 'Situs/Beranda', function (array $props): void {
            $site = $props['site'];
            $urls = array_column($site['nav'], 'url');

            $this->assertContains(site_url('persyaratan'), $urls);
            $this->assertNotContains(site_url('daftar'), $urls);
            $this->assertSame(['label' => 'Daftar', 'url' => site_url('daftar')], $site['register']);
            $this->assertTrue($site['nav'][0]['active'], 'Beranda is the current page');
            $this->assertSame('home-01', $site['nav'][0]['icon']);
            $this->assertSame('Berilmu dan berakhlak', $site['motto']);
            $this->assertSame('instagram', $site['social'][0]['network']);
            $this->assertNull($site['ticker']);
            $this->assertNull($site['popup']);
            $this->assertNull($site['suggestion']);
            $this->assertSame('Masuk Petugas', $props['t']['App']['staffLogin']);
            $this->assertSame('Tampilan baru sedang disiapkan', $props['t']['Publik']['beranda']['noteTitle']);
            $this->assertSame(site_url('/'), $props['oldHome']);
        });

        $body = (string) $result->response()->getBody();
        $this->assertStringContainsString('<meta name="robots" content="index, follow">', $body);
        $this->assertStringContainsString('hreflang="ar"', $body);
        // SSR is off in tests: the page renders in the browser.
        $this->assertStringContainsString('<div id="app"></div>', $body);
    }

    public function testEnglishAndArabicAddresses(): void
    {
        $this->assertInertia($this->get('en/baru'), 'Situs/Beranda', function (array $props): void {
            $this->assertSame('en', $props['locale']);
            $this->assertSame('Staff sign-in', $props['t']['App']['staffLogin']);
            $this->assertSame('A new look is on its way', $props['t']['Publik']['beranda']['noteTitle']);
            $this->assertSame(base_url('en/persyaratan'), $props['site']['nav'][1]['url']);
        });

        $result = $this->get('ar/baru');
        $this->assertInertia($result, 'Situs/Beranda', function (array $props): void {
            $this->assertSame('rtl', $props['dir']);
            $this->assertSame('مظهر جديد قيد الإعداد', $props['t']['Publik']['beranda']['noteTitle']);
        });
        $this->assertStringContainsString('<html lang="ar" dir="rtl">', (string) $result->response()->getBody());

        setting('School.languageAr', false);
        $this->get('ar/baru')->assertRedirectTo(base_url('baru'));
    }

    public function testTickerAndPopupFollowTheSitusSettings(): void
    {
        setting('Situs.newsEnabled', true);
        model(SiteNewsModel::class)->insert(['text' => 'Gelombang 1 dibuka', 'url' => '/jadwal', 'is_active' => 1, 'sort_order' => 1]);
        setting('Situs.popupEnabled', true);
        setting('Situs.popupTitle', 'Pengumuman penting');

        $this->assertInertia($this->get('baru'), 'Situs/Beranda', function (array $props): void {
            $ticker = $props['site']['ticker'];
            $this->assertSame([['text' => 'Gelombang 1 dibuka', 'url' => site_url('jadwal'), 'external' => false]], $ticker['items']);
            $this->assertSame('Pengumuman penting', $props['site']['popup']['title']);
            $this->assertFalse($props['site']['popup']['preview']);
        });
    }

    public function testSwitchedOffModulesLeaveTheirPartsOut(): void
    {
        setting('Situs.popupEnabled', true);
        setting('Situs.popupTitle', 'Pengumuman penting');
        Services::injectMock('modules', new ModuleRegistry(APPPATH . 'Modules', config('Features')->core, ['Pendaftaran']));

        $result = $this->get('baru');

        // Pendaftaran off: no register button, and Situs (which needs it) adds no popup or footer links.
        $this->assertInertia($result, 'Situs/Beranda', function (array $props): void {
            $this->assertNull($props['site']['register']);
            $this->assertNull($props['site']['popup']);
            $this->assertSame([], $props['site']['footerLinks']);
        });
    }

    public function testInertiaVisitGetsJson(): void
    {
        $result = $this->withHeaders($this->inertiaHeaders())->get('baru');

        $this->assertSame('true', $result->response()->getHeaderLine('X-Inertia'));
        $this->assertInertia($result, 'Situs/Beranda');
    }

    public function testOldHomePageIsUntouched(): void
    {
        $result = $this->get('/');

        $result->assertOK();
        $this->assertStringNotContainsString('data-page="app"', (string) $result->response()->getBody());
    }
}
