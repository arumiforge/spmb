<?php

declare(strict_types=1);

use App\Libraries\BrandingAssets;
use App\Libraries\ModuleRegistry;
use CodeIgniter\I18n\Time;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;
use Modules\Berkas\Models\DocumentTypeModel;
use Modules\Situs\Models\SiteQuestionModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Kartu\KartuFixtures;

/**
 * Home page (FR-WEB-01, overhaul stage 7): the React page `Situs/Beranda` and its props. The actions follow the
 * registration state, sections of switched-off modules get empty props, the map is only a Google Maps embed (or
 * the search map of the address), and the texts follow the page language (D-109). What the page draws from
 * these props is tested in app/Modules/Situs/Pages/Beranda.test.tsx.
 *
 * @internal
 */
final class HomeTest extends CIUnitTestCase
{
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use KartuFixtures;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        Time::setTestNow('2027-01-10 09:00:00', 'Asia/Jakarta');
        service('routes')->loadRoutes();
    }

    protected function tearDown(): void
    {
        Time::setTestNow();
        setting()->forget('Pendaftaran.onlineOpen');

        foreach (BrandingAssets::HERO_SLIDES as $key) {
            BrandingAssets::remove(BrandingAssets::file($key));
            setting()->forget('School.' . BrandingAssets::ASSETS[$key]['setting']);
        }

        foreach (['motto', 'mapEmbed', 'address', 'socialInstagram', 'socialFacebook', 'socialYoutube', 'socialTiktok', 'whatsapp'] as $key) {
            setting()->forget('School.' . $key);
        }

        Services::resetSingle('modules');
        Services::resetSingle('routes');
        Services::resetSingle('router');
        parent::tearDown();
    }

    /**
     * Props of the home page (optionally under /en or /ar).
     *
     * @return array<string, mixed>
     */
    private function home(string $path = '/'): array
    {
        $props = [];
        $this->assertInertia($this->get($path), 'Situs/Beranda', static function (array $p) use (&$props): void {
            $props = $p;
        });

        return $props;
    }

    /**
     * @param list<string> $disabled
     */
    private function disable(array $disabled): void
    {
        Services::injectMock('modules', new ModuleRegistry(APPPATH . 'Modules', config('Features')->core, $disabled));
        // Reload the routes as a request would: a switched-off module has none (D-147).
        Services::resetSingle('routes');
        Services::resetSingle('router');
    }

    public function testRegisterButtonWhileAWaveIsOpen(): void
    {
        $this->makeWave(['name' => 'Gelombang 1', 'starts_on' => '2027-01-04', 'ends_on' => '2027-02-27']);

        $props = $this->home();

        $this->assertSame(site_url('daftar'), $props['links']['register']);
        $this->assertSame(site_url('cek-status'), $props['links']['checkStatus']);
        $this->assertSame(site_url('persyaratan'), $props['links']['requirements']);
        $this->assertSame(['state' => 'open', 'text' => 'Gelombang 1 sedang dibuka sampai 27 Februari 2027.'], $props['hero']['banner']);
        $this->assertSame(lang('SitusPublik.home.introOpen'), $props['hero']['intro']);
        $this->assertSame('Daftar Sekarang', $props['t']['SitusPublik']['common']['register']);
        // The page is rendered on the server (D-142); the head carries the tagline and the school.
        $this->assertStringContainsString('<title>Sistem Penerimaan Murid Baru (SPMB) &middot; ', (string) $this->get('/')->getBody());
    }

    public function testNoRegisterButtonWithoutOpenWave(): void
    {
        $this->makeWave(['name' => 'Gelombang 2', 'starts_on' => '2027-03-01', 'ends_on' => '2027-04-15']);

        $props = $this->home();

        $this->assertNull($props['links']['register']);
        $this->assertSame(site_url('cek-status'), $props['links']['checkStatus']);
        $this->assertSame('upcoming', $props['hero']['banner']['state']);
        $this->assertStringContainsString('Gelombang 2 dibuka mulai 1 Maret 2027.', $props['hero']['banner']['text']);
        $this->assertSame(lang('SitusPublik.home.introClosed'), $props['hero']['intro']);
    }

    public function testNoRegisterButtonWhenOnlineFormIsOff(): void
    {
        setting('Pendaftaran.onlineOpen', false);
        $this->makeWave();

        $props = $this->home();

        $this->assertNull($props['links']['register']);
        $this->assertSame('offline', $props['hero']['banner']['state']);
        $this->assertStringContainsString('datang langsung', $props['hero']['intro']);
        $this->assertSame(site_url('cek-status'), $props['links']['checkStatus']);
    }

    public function testNoBannerOnceRegistrationIsClosed(): void
    {
        $this->makeWave(['starts_on' => '2026-11-01', 'ends_on' => '2026-12-31']);

        $props = $this->home();

        // "closed" is said by the intro; the hero shows no notice for it.
        $this->assertNull($props['hero']['banner']);
        $this->assertNull($props['links']['register']);
    }

    public function testWithoutRegistrationModuleOnlyTheGuideIsOffered(): void
    {
        $this->disable(['Pendaftaran']);
        $this->makeWave();

        $props = $this->home();

        $this->assertNull($props['links']['register']);
        $this->assertNull($props['links']['checkStatus']);
        $this->assertSame(site_url('panduan'), $props['links']['guide']);
        $this->assertNull($props['hero']['banner']);
        $this->assertSame(lang('SitusPublik.home.introGuide'), $props['hero']['intro']);
        $this->assertFalse($props['steps']);
        $this->assertNull($props['site']['register']);
    }

    public function testWithoutSitusModuleTheTeasersAreLeftOut(): void
    {
        $this->makeWave();
        $this->disable(['Situs']);

        $props = $this->home();

        $this->assertSame([], $props['waves']);
        $this->assertSame([], $props['documents']);
        $this->assertSame([], $props['questions']);
        $this->assertNull($props['links']['requirements']);
        $this->assertNull($props['links']['schedule']);
        $this->assertNull($props['links']['qa']);
        $this->assertTrue($props['steps']);
    }

    public function testHomeShowsTheSlogan(): void
    {
        setting('School.motto', 'Beriman, Cerdas, Terampil');

        $this->assertSame('Beriman, Cerdas, Terampil', $this->home()['site']['motto']);
    }

    public function testMapIsShownOnlyForAGoogleMapsEmbedUrl(): void
    {
        setting('School.mapEmbed', 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3961');
        setting('School.address', '');

        $map = $this->home()['map'];
        $this->assertSame('https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3961', $map['embedUrl']);
        $this->assertNotNull($map['directionsUrl']);
        $this->assertSame(lang('App.mapTitle', [(string) setting('School.name')]), $map['title']);

        // A value that slipped into the settings some other way is never shown.
        setting('School.mapEmbed', 'https://evil.example/maps/embed?pb=1');
        $this->assertSame(['embedUrl' => null, 'directionsUrl' => null], array_intersect_key($this->home()['map'], ['embedUrl' => 1, 'directionsUrl' => 1]));
        $this->assertStringNotContainsString('evil.example', (string) $this->get('/')->getBody());
    }

    public function testAddressWithoutEmbedStillShowsAMapPreview(): void
    {
        setting('School.mapEmbed', '');
        setting('School.address', "Jl. Contoh No. 1\nKudus");

        $props = $this->home();

        // D-091: a preview map of the address, not only the directions link.
        $this->assertStringStartsWith('https://maps.google.com/maps?q=', (string) $props['map']['embedUrl']);
        $this->assertStringContainsString('Jl.%20Contoh%20No.%201%20Kudus', (string) $props['map']['embedUrl']);
        $this->assertStringContainsString('output=embed', (string) $props['map']['embedUrl']);
        $this->assertStringStartsWith('https://www.google.com/maps/search/?api=1&query=', (string) $props['map']['directionsUrl']);
        $this->assertSame("Jl. Contoh No. 1\nKudus", $props['site']['contact']['address']);
    }

    public function testContactsAndOneMapAreSent(): void
    {
        setting('School.mapEmbed', 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3961');
        setting('School.address', 'Jl. Contoh No. 1');
        setting('School.whatsapp', '081234567890');

        $props = $this->home();

        // D-096: the contact card and one map beside it (the order is the page's, see Beranda.test.tsx).
        $this->assertSame('Jl. Contoh No. 1', $props['site']['contact']['address']);
        $this->assertSame('081234567890', $props['site']['contact']['whatsapp']);
        $this->assertStringContainsString('wa.me/', $props['site']['contact']['whatsappUrl']);
        $this->assertNotNull($props['map']['embedUrl']);
        $this->assertSame('Buka petunjuk arah', $props['t']['SitusPublik']['home']['directions']);
    }

    public function testSocialLinksOnlyWhenSet(): void
    {
        setting('School.whatsapp', '');
        $this->assertSame([], $this->home()['site']['social']);

        setting('School.socialInstagram', 'https://instagram.com/smpcontoh');
        setting('School.socialYoutube', 'javascript:alert(1)');

        $social = $this->home()['site']['social'];
        $this->assertSame(['https://instagram.com/smpcontoh'], array_column($social, 'url'));
        $this->assertStringNotContainsString('javascript:alert(1)', (string) $this->get('/')->getBody());
    }

    public function testUploadedSlidesFillTheHero(): void
    {
        // No painting any more (D-135): without uploads the hero shows the logo.
        $this->assertSame([], $this->home()['hero']['slides']);

        setting('School.heroSlide2Path', BrandingAssets::storeFile(SUPPORTPATH . 'Branding/pack/share.png', 'heroSlide2'));

        $slides = $this->home()['hero']['slides'];
        $this->assertCount(1, $slides);
        $this->assertStringStartsWith(site_url('aset/slide-2'), $slides[0]['src']);
        $this->assertSame(lang('App.altUploadedSlide', [(string) setting('School.name')]), $slides[0]['alt']);
    }

    public function testFooterLinksAreOnlyStatusQuestionsAndGuide(): void
    {
        // Tanya Jawab joins only when the school has published questions (none in this test).
        $this->assertSame(['Cek Status', 'Panduan'], array_column($this->home()['site']['footerLinks'], 'label'));
    }

    public function testPublicPagesUseTheOfficialName(): void
    {
        $props = $this->home();
        $body  = (string) $this->get('/')->getBody();

        // D-093: the default tagline is the official name.
        $this->assertSame('Sistem Penerimaan Murid Baru (SPMB)', $props['site']['tagline']);
        $this->assertSame((string) setting('School.name'), $props['school']['name']);
        // D-094: the HTML is sent without indentation.
        $this->assertDoesNotMatchRegularExpression('/\n[ \t]+</', $body);
    }

    public function testHowToRegisterHasFourSteps(): void
    {
        $this->makeWave(['name' => 'Gelombang 1', 'starts_on' => '2027-01-04', 'ends_on' => '2027-02-27']);

        $props = $this->home();

        $this->assertTrue($props['steps']);
        $steps = $props['t']['SitusPublik']['home']['steps'];
        $this->assertCount(4, $steps);
        $this->assertSame('Siapkan data dan berkas', $steps[0]['title']);
        $this->assertSame('Langkah {0}', $props['t']['SitusPublik']['home']['step']);
    }

    public function testWavesOfTheCurrentYearInTimeOrder(): void
    {
        $this->makeWave(['name' => 'Gelombang Akhir', 'starts_on' => '2027-03-01', 'ends_on' => '2027-04-15']);
        $this->makeWave(['name' => 'Gelombang Utama', 'starts_on' => '2027-01-04', 'ends_on' => '2027-02-27', 'quota' => 120]);
        $this->makeWave(['name' => 'Gelombang Nonaktif', 'is_active' => 0]);
        $this->makeWave(['name' => 'Gelombang Tahun Lalu', 'academic_year' => '2026/2027']);

        $waves = $this->home()['waves'];

        $this->assertSame(['Gelombang Utama', 'Gelombang Akhir'], array_column($waves, 'name'));
        $this->assertSame('4 Januari 2027, 00.00 WIB', $waves[0]['opens']);
        $this->assertSame('120', $waves[0]['quota']);
        $this->assertSame(site_url('jadwal'), $this->home()['links']['schedule']);
    }

    public function testDocumentsWithAndWithoutBerkas(): void
    {
        $types = model(DocumentTypeModel::class);
        $types->insert(['code' => 'kk', 'name' => 'Kartu Keluarga', 'is_required' => 1, 'in_form' => 1, 'max_size_kb' => 2048, 'extensions' => 'jpg,png', 'sort_order' => 1]);
        $types->insert(['code' => 'akta', 'name' => 'Akta Kelahiran', 'kind' => 'paper', 'is_required' => 1, 'due_self' => 'reregistration', 'sort_order' => 2]);

        $documents = $this->home()['documents'];
        $this->assertSame(['Kartu Keluarga', 'Akta Kelahiran'], array_column($documents, 'name'));
        $this->assertSame(['upload', 'paper'], array_column($documents, 'kind'));
        $this->assertTrue($documents[0]['inForm']);
        $this->assertSame('2 MB', $documents[0]['maxSize']);
        $this->assertSame('reregistration', $documents[1]['due']);
        $this->assertNull($documents[1]['formats']);

        $this->disable(['Berkas']);
        $this->assertSame([], $this->home()['documents']);
    }

    public function testAtMostFourQuestionsAndTheLinkToAll(): void
    {
        $model = model(SiteQuestionModel::class);

        for ($i = 1; $i <= 6; $i++) {
            $model->insert(['topic' => 'Umum', 'question' => 'Pertanyaan ' . $i . '?', 'answer' => 'Jawaban **' . $i . '**.', 'sort_order' => $i, 'is_published' => 1]);
        }

        $props = $this->home();

        $items = array_merge(...array_column($props['questions'], 'items'));
        $this->assertCount(4, $items);
        $this->assertSame('Pertanyaan 1?', $items[0]['question']);
        $this->assertStringStartsWith('pertanyaan-', $items[0]['id']);
        $this->assertStringContainsString('<strong>1</strong>', $items[0]['html']);
        $this->assertSame(site_url('tanya-jawab'), $props['links']['qa']);
    }

    public function testTextsFollowThePageLanguage(): void
    {
        $this->makeWave(['name' => 'Gelombang 1', 'starts_on' => '2027-01-04', 'ends_on' => '2027-02-27']);

        $en = $this->home('en/');
        $this->assertSame('en', $en['locale']);
        $this->assertSame('How to register', $en['t']['SitusPublik']['home']['stepsTitle']);
        $this->assertSame('Open now', $en['t']['SitusPublik']['waves']['status']['aktif']);

        $ar = $this->home('ar/');
        $this->assertSame('rtl', $ar['dir']);
        $this->assertSame('طريقة التسجيل', $ar['t']['SitusPublik']['home']['stepsTitle']);
        $this->assertStringContainsString('<html lang="ar" dir="rtl"', (string) $this->get('ar/')->getBody());

        $this->assertSame('Cara mendaftar', $this->home()['t']['SitusPublik']['home']['stepsTitle']);
    }
}
