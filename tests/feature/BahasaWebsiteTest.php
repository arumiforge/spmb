<?php

declare(strict_types=1);

use App\Libraries\Locales;
use App\Models\UserModel;
use CodeIgniter\I18n\Time;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\School;
use Config\Services;
use Modules\Berkas\Models\DocumentTypeModel;
use Modules\Situs\Models\SiteNewsModel;
use Modules\Situs\Models\SiteQuestionModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Pendaftaran\PendaftaranFixtures;

/**
 * Public website in Indonesian, English (/en/…) and Arabic (/ar/…) (D-109): address prefixes,
 * lang/dir, hreflang and switcher links, staff and file addresses, forms under a prefix, fallbacks,
 * the school's translations, switching a language off, dates and the remembered language.
 *
 * @internal
 */
final class BahasaWebsiteTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use PendaftaranFixtures;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        $this->resetVisitor();
        service('throttler')->remove('daftar-' . md5('0.0.0.0'));
        Time::setTestNow('2027-01-10 09:00:00', 'Asia/Jakarta');
        service('routes')->loadRoutes();
    }

    protected function tearDown(): void
    {
        Time::setTestNow();
        $this->forgetPendaftaranSettings();

        foreach (['School.languageEn', 'School.languageAr', 'School.motto', 'School.motto_en', 'School.tagline', 'School.tagline_ar', 'Situs.newsEnabled'] as $key) {
            setting()->forget($key);
        }

        service('superglobals')->setCookieArray([]);
        service('superglobals')->setServer('HTTP_REFERER', '');
        $this->resetVisitor();
        parent::tearDown();
    }

    public function testPrefixesRouteTheSamePagesInEnglishAndArabic(): void
    {
        $en = $this->get('en/persyaratan');
        $en->assertOK();
        $this->assertStringContainsString('<html lang="en" dir="ltr"', (string) $en->getBody());
        $en->assertSee('Admission requirements');
        $this->assertStringContainsString(base_url('en/jadwal'), (string) $en->getBody());

        $ar = $this->get('ar/jadwal');
        $ar->assertOK();
        $this->assertStringContainsString('<html lang="ar" dir="rtl"', (string) $ar->getBody());
        $ar->assertSee('جدول التسجيل');
        // The Arabic font is preloaded only on Arabic pages.
        $this->assertStringNotContainsString('noto-sans-arabic', $en->getBody());

        $id = $this->get('persyaratan');
        $this->assertStringContainsString('<html lang="id" dir="ltr"', (string) $id->getBody());
        $id->assertSee('Persyaratan Pendaftaran');
    }

    public function testHomeHasHreflangLinksAndTheSwitcher(): void
    {
        $result = $this->get('en/');

        $result->assertOK();
        $this->assertStringContainsString('<link rel="alternate" hreflang="id" href="' . base_url('/') . '">', (string) $result->getBody());
        $this->assertStringContainsString('<link rel="alternate" hreflang="en" href="' . base_url('en/') . '">', (string) $result->getBody());
        $this->assertStringContainsString('<link rel="alternate" hreflang="ar" href="' . base_url('ar/') . '">', (string) $result->getBody());
        $this->assertStringContainsString('<link rel="alternate" hreflang="x-default" href="' . base_url('/') . '">', (string) $result->getBody());
        $this->assertStringContainsString('<meta property="og:locale" content="en_US">', (string) $result->getBody());
        $this->assertStringContainsString('<link rel="canonical" href="' . base_url('en/') . '">', (string) $result->getBody());
        // Switcher (LanguageSwitcher): the same page in every language; the current one is the page's locale.
        $props = $this->inertiaPage($result)['props'];
        $this->assertSame('en', $props['locale']);
        $this->assertSame(['id' => base_url('/'), 'en' => base_url('en/'), 'ar' => base_url('ar/')], array_column($props['languages'], 'url', 'code'));
        $this->assertSame('New Student Admission System (SPMB)', $props['site']['tagline']);
        // The footer's visitor line (Analitik) follows the language too.
        setting('Analitik.showInFooter', true);
        $this->assertSame('Visitors today', $this->inertiaPage($this->get('en/'))['props']['site']['visitors']['labels']['today']);
    }

    public function testSwitcherKeepsThePathAndQuery(): void
    {
        $result = $this->get('ar/tanya-jawab?q=biaya');

        $body = html_entity_decode((string) $result->getBody(), ENT_QUOTES | ENT_HTML5);
        $this->assertStringContainsString('href="' . base_url('en/tanya-jawab') . '?q=biaya"', $body);
        $this->assertStringContainsString('href="' . base_url('tanya-jawab') . '?q=biaya"', $body);
    }

    public function testStaffAndFileAddressesNeverCarryAPrefix(): void
    {
        $this->get('en/admin')->assertRedirectTo(base_url('admin'));
        $this->get('ar/masuk')->assertRedirectTo(base_url('masuk'));
        $this->get('en/aset/logo')->assertRedirectTo(base_url('aset/logo'));

        $page  = $this->get('en/');
        $body  = (string) $page->getBody();
        $props = $this->inertiaPage($page)['props'];

        // Built assets and the sign-in link stay unprefixed; page links get the prefix. Asset tags exist only
        // after `npm run build` (the PHP job in CI has no build).
        if (is_file(FCPATH . 'build/.vite/manifest.json')) {
            $this->assertStringContainsString(base_url('build/'), $body);
        }
        $this->assertStringNotContainsString('/en/build/', $body);
        $this->assertSame(base_url('masuk'), $props['urls']['login']);
        $this->assertStringNotContainsString('/en/masuk', $body);
        $this->assertSame(base_url('en/cek-status'), $props['links']['checkStatus']);
    }

    public function testSwitchedOffLanguageRedirectsAndHides(): void
    {
        setting('School.languageAr', false);

        $this->get('ar/jadwal')->assertRedirectTo(base_url('jadwal'));

        $result = $this->get('en/jadwal');
        $result->assertOK();
        $this->assertStringNotContainsString('hreflang="ar"', (string) $result->getBody());
        $this->assertStringNotContainsString('data-bahasa="ar"', (string) $result->getBody());

        setting('School.languageEn', false);
        $id = $this->get('jadwal');
        // Only Indonesian left: no switcher and no alternates.
        $this->assertStringNotContainsString('data-bahasa-pilih', (string) $id->getBody());
        $this->assertStringNotContainsString('hreflang=', (string) $id->getBody());
    }

    public function testRegistrationPageUnderAPrefixSpeaksTheLanguage(): void
    {
        // The React form (overhaul stage 5) gets its texts in the language of the prefix.
        $en = $this->get('en/daftar');
        $en->assertOK();
        $body = html_entity_decode((string) $en->getBody(), ENT_QUOTES);
        $this->assertStringContainsString('"component":"Pendaftaran/Daftar"', $body);
        $this->assertStringContainsString(json_encode('Registration Form'), $body);
        $this->assertStringNotContainsString(json_encode('Formulir Pendaftaran'), $body);

        $ar = $this->get('ar/daftar');
        $ar->assertOK();
        $this->assertStringContainsString(lang('Daftar.title', [], 'ar'), html_entity_decode((string) $ar->getBody(), ENT_QUOTES));
    }

    public function testMissingTranslationsFallBackToIndonesian(): void
    {
        // A staff string that has no English version.
        $this->assertSame('Tanya jawab', lang('Situs.qaAdminTitle', [], 'en'));
        // A list translated in part keeps the Indonesian entries it lacks.
        $alts = lang('App.altStates', [], 'en');
        $this->assertSame('An empty question box.', $alts['state/kosong-tanya-jawab']);
        $this->assertSame('Keranjang berisi tali kartu petugas.', $alts['state/kosong-pengguna']);
        // English system messages still come from the framework.
        $this->assertStringContainsString('{field}', lang('Validation.required', [], 'en'));
    }

    public function testSchoolTranslationsShowAndEmptyOnesFallBack(): void
    {
        $this->makeWave(['name' => 'Gelombang 1', 'name_en' => 'Round 1', 'name_ar' => '', 'starts_on' => '2026-01-01', 'ends_on' => '2027-12-31']);
        setting('School.motto', 'Berakhlak dan berilmu');
        setting('School.motto_en', 'Good character and knowledge');

        $en = $this->inertiaPage($this->get('en/jadwal'))['props'];
        $this->assertSame('Round 1', $en['waves'][0]['name']);
        $this->assertSame('Good character and knowledge', $en['site']['motto']);

        $ar = $this->inertiaPage($this->get('ar/jadwal'))['props'];
        $this->assertSame('Gelombang 1', $ar['waves'][0]['name']);
        $this->assertSame('Berakhlak dan berilmu', $ar['site']['motto']);

        model(SiteQuestionModel::class)->insert(['topic' => 'Biaya', 'question' => 'Apakah gratis?', 'answer' => 'Ya, gratis.', 'question_ar' => 'هل التسجيل مجاني؟', 'answer_ar' => 'نعم، مجاني.', 'topic_ar' => 'الرسوم', 'sort_order' => 1, 'is_published' => 1]);
        $qa = $this->inertiaPage($this->get('ar/tanya-jawab'))['props']['topics'][0];
        $this->assertSame('الرسوم', $qa['topic']);
        $this->assertSame('هل التسجيل مجاني؟', $qa['items'][0]['question']);
        $this->assertSame('Apakah gratis?', $this->inertiaPage($this->get('en/tanya-jawab'))['props']['topics'][0]['items'][0]['question']);

        setting('Situs.newsEnabled', true);
        model(SiteNewsModel::class)->insert(['text' => 'Tes bulan Januari', 'text_en' => 'Test in January', 'url' => '', 'is_active' => 1, 'sort_order' => 1]);
        $this->assertSame('Test in January', $this->inertiaPage($this->get('en/'))['props']['site']['ticker']['items'][0]['text']);
        $this->assertSame('Tes bulan Januari', $this->inertiaPage($this->get('/'))['props']['site']['ticker']['items'][0]['text']);

        model(DocumentTypeModel::class)->insert(['code' => 'kk-uji', 'name' => 'Kartu Keluarga', 'name_en' => 'English name of the document', 'is_required' => 1, 'may_follow' => 0, 'max_size_kb' => 1024, 'extensions' => 'pdf', 'sort_order' => 1, 'is_active' => 1]);
        $this->assertContains('English name of the document', array_column($this->inertiaPage($this->get('en/persyaratan'))['props']['documents'], 'name'));
    }

    public function testDefaultSloganIsTranslated(): void
    {
        setting('School.tagline', (new School())->tagline);

        $this->get('ar/')->assertSee('نظام قبول الطلاب الجدد (SPMB)');

        setting('School.tagline_ar', 'شعار المدرسة');
        $this->get('ar/')->assertSee('شعار المدرسة');
    }

    public function testDatesFollowTheLanguageWithWesternDigits(): void
    {
        $request = service('incomingrequest', null, false);
        Services::injectMock('request', $request);
        Locales::apply($request, 'id');

        $this->assertSame('10 Januari 2027', tanggal_indo('2027-01-10'));
        $this->assertSame('10 January 2027', Locales::withLocale('en', static fn (): string => tanggal_indo('2027-01-10')));
        $this->assertSame('10 يناير 2027', Locales::withLocale('ar', static fn (): string => tanggal_indo('2027-01-10')));
        // Intl dates keep Western digits too (registration state compares them as strings).
        $this->assertSame('2027-01-10', Locales::withLocale('ar', static fn (): string => Time::today()->toDateString()));
        $this->assertSame('id', locale_current());
    }

    public function testNotFoundPageUsesTheLanguage(): void
    {
        $result = $this->get('en/halaman-yang-tidak-ada');

        $result->assertStatus(404);
        $result->assertSee('Page not found');
        $this->assertStringContainsString('<html lang="en" dir="ltr"', (string) $result->getBody());
    }

    public function testParentGuideIsTranslated(): void
    {
        $titles = fn (string $path): array => array_column($this->inertiaPage($this->get($path))['props']['guide']['sections'], 'title');

        $en = $this->inertiaPage($this->get('en/panduan/calon-murid'))['props']['guide'];
        $this->assertContains('Registering online', array_column($en['sections'], 'title'));
        // Links to pages of the website keep the language.
        $this->assertStringContainsString('href="' . base_url('en/daftar') . '"', html_entity_decode(implode('', array_column($en['sections'], 'html')), ENT_QUOTES | ENT_HTML5));

        $this->assertContains('التسجيل عبر الإنترنت', $titles('ar/panduan/calon-murid'));
        $this->assertContains('Mendaftar online', $titles('panduan/calon-murid'));
    }

    public function testLanguageIsRememberedAndOfferedOnIndonesianEntryPages(): void
    {
        $this->get('en/jadwal')->assertCookie(Locales::COOKIE, 'en');

        service('superglobals')->setCookie(Locales::COOKIE, 'en');
        $entry = $this->get('jadwal');
        $entry->assertOK();
        $suggestion = $this->inertiaPage($entry)['props']['site']['suggestion'];
        $this->assertSame('en', $suggestion['code']);
        $this->assertSame('Continue in English', $suggestion['go']);
        // No redirect: the Indonesian address keeps showing Indonesian.
        $this->assertSame('id', $this->inertiaPage($entry)['props']['locale']);

        // Moving inside the site (e.g. pressing "ID") changes the remembered language.
        service('superglobals')->setServer('HTTP_REFERER', base_url('en/jadwal'));
        $inside = $this->withHeaders(['Referer' => base_url('en/jadwal')])->get('jadwal');
        $this->assertNull($this->inertiaPage($inside)['props']['site']['suggestion']);
        $inside->assertCookie(Locales::COOKIE, 'id');
    }

    public function testAdminSavesTranslationsOfSchoolTexts(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->post('admin/tanya-jawab/tambah', [
            'topic'        => 'Biaya',
            'question'     => 'Apakah gratis?',
            'answer'       => 'Ya.',
            'is_published' => '1',
            'question_en'  => 'Is it free?',
            'question_ar'  => '',
            'answer_en'    => 'Yes.',
        ])->assertRedirect();

        $row = model(SiteQuestionModel::class)->where('question', 'Apakah gratis?')->first();
        $this->assertSame('Is it free?', $row['question_en']);
        $this->assertNull($row['question_ar']);

        $this->assertInertia($this->actingAs($admin)->get('admin/tanya-jawab/' . $row['id'] . '/ubah'), 'Situs/Admin/TanyaJawab', function (array $props): void {
            $this->assertSame(['en', 'ar'], $props['locales']);
            $values = $props['groups'][0]['items'][0]['values'];
            $this->assertSame(['Is it free?', '', 'Yes.'], [$values['question_en'], $values['question_ar'], $values['answer_en']]);
        });
    }

    public function testAdminSwitchesALanguageOff(): void
    {
        $admin = $this->makeAdmin();
        $this->assertInertia($this->actingAs($admin)->get('admin/pengaturan/sekolah'), 'Pengaturan/Sekolah', function (array $props): void {
            $this->assertSame('Bahasa website', $props['t']['Pengaturan']['sectionLanguages']);
            $this->assertSame(['en', 'ar'], $props['translations']);
        });

        $this->actingAs($admin)->post('admin/pengaturan/sekolah', [
            'name'          => 'SMP Contoh',
            'shortName'     => 'SMP Contoh',
            'primaryColor'  => '#2563eb',
            'timezoneLabel' => 'WIB',
            'languageEn'    => '1',
            'languageAr'    => '0',
            'motto_en'      => 'Good character',
        ])->assertRedirect();

        $this->assertTrue((bool) setting('School.languageEn'));
        $this->assertFalse((bool) setting('School.languageAr'));
        $this->assertSame('Good character', setting('School.motto_en'));
        $this->assertSame(['id', 'en'], Locales::enabled());
    }

    private function makeAdmin(): User
    {
        $users = model(UserModel::class, false);
        $users->save(new User(['username' => 'adminbahasa', 'email' => 'adminbahasa@example.test', 'password' => 'Rahasia-Kuat-2027', 'full_name' => 'Admin Bahasa']));
        $user = $users->findById($users->getInsertID());
        $user->addGroup('admin');
        $user->activate();

        return $user;
    }
}
