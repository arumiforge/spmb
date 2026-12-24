<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Situs\Contracts\VisitorCounts;
use App\Modules\Situs\Models\SiteNewsItem;
use App\Modules\Situs\Models\SiteQnaItem;
use App\Modules\Situs\Support\Chrome\Popup;
use App\Platform\Modules\ModuleManager;
use Illuminate\Support\Facades\Date;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/**
 * The `site` page prop (D-235): menu, register button, identity, footer links, ticker, popup and visitor counter,
 * built from each school's own settings and rows.
 */
beforeEach(function (): void {
    $this->withoutVite();
    school('a', makeCurrent: false);
    school('b', makeCurrent: false);
});

/**
 * @return array<string, mixed>
 */
function siteProp(string $url): array
{
    $site = null;

    test()->get($url)->assertOk()->assertInertia(function (Assert $page) use (&$site): Assert {
        $site = $page->toArray()['props']['site'] ?? null;

        return $page;
    });

    expect($site)->toBeArray();

    /** @var array<string, mixed> $site */
    return $site;
}

it('builds the menu of the module pages with the current page marked', function (): void {
    $site = siteProp('http://a.test/persyaratan');

    expect(array_column($site['nav'], 'url'))->toBe(['/', '/persyaratan', '/jadwal', '/panduan-pendaftaran'])
        ->and(array_column($site['nav'], 'label'))->toBe(['Beranda', 'Persyaratan', 'Jadwal', 'Panduan'])
        ->and(array_column($site['nav'], 'active'))->toBe([false, true, false, false])
        ->and($site['register'])->toBe(['label' => 'Daftar', 'url' => '/daftar'])
        ->and($site['popup'])->toBeNull()
        ->and($site['visitors'])->toBeNull()
        ->and(array_column($site['footerLinks'], 'href'))->toBe(['/panduan-pendaftaran']);
});

it('links questions and answers only while they are on and one is published', function (): void {
    schoolSetting('a', 'site.qna.enabled', true);
    schoolSetting('b', 'site.qna.enabled', true);
    school('a');
    SiteQnaItem::factory()->create(['is_published' => false]);
    school('b');
    SiteQnaItem::factory()->create(['is_published' => true]);
    School::forgetCurrent();

    expect(array_column(siteProp('http://a.test/jadwal')['nav'], 'url'))->not->toContain('/tanya-jawab')
        ->and(array_column(siteProp('http://b.test/jadwal')['nav'], 'url'))->toContain('/tanya-jawab');

    schoolSetting('b', 'site.qna.enabled', false);
    expect(array_column(siteProp('http://b.test/jadwal')['nav'], 'url'))->not->toContain('/tanya-jawab');
});

it('keeps only the home link, without ticker or popup, while Situs is off', function (): void {
    schoolSetting('a', 'site.ticker.enabled', true);
    schoolSetting('a', 'site.popup.enabled', true);
    schoolSetting('a', 'site.popup.title', ['id' => 'Pendaftaran dibuka']);
    school('a');
    SiteNewsItem::factory()->create();
    resolve(ModuleManager::class)->disable('situs');
    School::forgetCurrent();

    $site = siteProp('http://a.test/');

    expect(array_column($site['nav'], 'url'))->toBe(['/'])
        ->and($site['nav'][0]['active'])->toBeTrue()
        ->and($site['ticker'])->toBeNull()
        ->and($site['popup'])->toBeNull()
        ->and($site['footerLinks'])->toBe([]);
});

it('uses the page language for menu URLs and labels', function (): void {
    schoolSetting('a', 'school.languages', ['id', 'en', 'ar']);

    $en = siteProp('http://a.test/en/jadwal');
    $ar = siteProp('http://a.test/ar');

    expect(array_column($en['nav'], 'url'))->toBe(['/en', '/en/persyaratan', '/en/jadwal', '/en/panduan-pendaftaran'])
        ->and($en['nav'][0]['label'])->toBe('Home')
        ->and($en['nav'][2]['active'])->toBeTrue()
        ->and($ar['nav'][0]['url'])->toBe('/ar')
        ->and($ar['nav'][0]['active'])->toBeTrue();
});

it('shows each school its own identity, contacts and social links', function (): void {
    schoolSetting('a', 'school.identity.phone', '0291 123456');
    schoolSetting('a', 'school.identity.whatsapp', '081234567890');
    schoolSetting('a', 'school.identity.email', 'info@a.test');
    schoolSetting('a', 'school.identity.address', 'Jalan Contoh 1');
    schoolSetting('a', 'school.identity.social_links', ['instagram' => 'https://instagram.com/a', 'facebook' => 'javascript:alert(1)']);
    schoolSetting('a', 'school.identity.motto', ['id' => 'Berilmu dan berakhlak', 'en' => 'Knowledge and character']);
    schoolSetting('a', 'school.branding.logo_landscape', 'branding/wide.png');
    schoolSetting('a', 'school.identity.parent_organization_name', 'Yayasan Contoh');
    schoolSetting('a', 'school.languages', ['id', 'en']);

    $a = siteProp('http://a.test/');
    $aEn = siteProp('http://a.test/en');
    $b = siteProp('http://b.test/');

    expect($a['contact'])->toBe([
        'address' => 'Jalan Contoh 1',
        'phone' => '0291 123456',
        'phoneHref' => 'tel:0291123456',
        'whatsapp' => '081234567890',
        'whatsappUrl' => 'https://wa.me/6281234567890',
        'email' => 'info@a.test',
    ])
        ->and(array_column($a['social'], 'network'))->toBe(['instagram', 'whatsapp'])
        ->and($a['motto'])->toBe('Berilmu dan berakhlak')
        ->and($aEn['motto'])->toBe('Knowledge and character')
        ->and($a['logoWide'])->toBe(['light' => '/aset/merek/wide.png', 'dark' => '/aset/merek/wide.png'])
        ->and($a['partner'])->toBe(['name' => 'Yayasan Contoh', 'logo' => null])
        ->and($b['contact']['phone'])->toBe('')
        ->and($b['social'])->toBe([])
        ->and($b['logoWide'])->toBeNull()
        ->and($b['partner'])->toBeNull()
        ->and($b['motto'])->toBe('');
});

it('keeps only well-formed footer links and hides links to pages that are off', function (): void {
    schoolSetting('a', 'site.footer_links', [
        ['label' => 'Dinas', 'label_en' => 'Office', 'url' => 'https://dinas.example'],
        ['label' => 'Jadwal', 'url' => '/jadwal'],
        ['label' => 'Tanya', 'url' => '/tanya-jawab'],
        ['label' => 'Skrip', 'url' => 'javascript:alert(1)'],
        ['label' => 'Lain host', 'url' => '//evil.example'],
        ['label' => 'Tersembunyi', 'url' => '/x', 'active' => false],
        ['label' => '', 'url' => '/y'],
        'bukan tautan',
        ['label' => 'Cek', 'url' => '/cek-status'],
    ]);
    schoolSetting('a', 'school.languages', ['id', 'en']);

    expect(siteProp('http://a.test/')['footerLinks'])->toBe([
        ['label' => 'Dinas', 'href' => 'https://dinas.example', 'external' => true],
        ['label' => 'Jadwal', 'href' => '/jadwal', 'external' => false],
        ['label' => 'Cek', 'href' => '/cek-status', 'external' => false],
    ])
        ->and(siteProp('http://a.test/en')['footerLinks'][0]['label'])->toBe('Office')
        ->and(siteProp('http://a.test/en')['footerLinks'][1]['href'])->toBe('/en/jadwal');
});

it('shows ticker messages of today in the school time zone, translated with fallback', function (): void {
    Date::setTestNow('2027-03-10 18:00:00'); // 01:00 on 11 March in Asia/Jakarta
    schoolSetting('a', 'site.ticker.enabled', true);
    schoolSetting('a', 'school.languages', ['id', 'ar']);
    school('a');
    SiteNewsItem::factory()->create(['text' => 'Mulai hari ini', 'text_ar' => null, 'starts_on' => '2027-03-11', 'url' => '/jadwal', 'sort_order' => 2]);
    SiteNewsItem::factory()->create(['text' => 'Sudah lewat', 'ends_on' => '2027-03-10']);
    SiteNewsItem::factory()->create(['text' => 'Tidak aktif', 'is_active' => false]);
    SiteNewsItem::factory()->create(['text' => 'Pertama', 'text_ar' => 'الأول', 'url' => 'javascript:alert(1)', 'sort_order' => 1]);
    School::forgetCurrent();

    $ticker = siteProp('http://a.test/jadwal')['ticker'];
    $ar = siteProp('http://a.test/ar/jadwal')['ticker'];

    expect($ticker['interval'])->toBe(5000)
        ->and($ticker['items'])->toBe([
            ['text' => 'Pertama', 'url' => null, 'external' => false],
            ['text' => 'Mulai hari ini', 'url' => '/jadwal', 'external' => false],
        ])
        ->and(array_column($ar['items'], 'text'))->toBe(['الأول', 'Mulai hari ini'])
        ->and(siteProp('http://b.test/jadwal')['ticker'])->toBeNull();
});

it('shows the popup on the home page only, with safe text and a version that follows the content', function (): void {
    schoolSetting('a', 'site.popup.enabled', true);
    schoolSetting('a', 'site.popup.title', ['id' => 'Pendaftaran dibuka', 'en' => 'Registration open']);
    schoolSetting('a', 'site.popup.body', ['id' => "Daftar **sekarang**.\n\n<script>alert(1)</script>\n\n[klik](javascript:alert(1))"]);
    schoolSetting('a', 'site.popup.image', 'branding/popup.webp');
    schoolSetting('a', 'site.popup.link_url', 'https://info.example');
    schoolSetting('a', 'school.languages', ['id', 'en']);

    $popup = siteProp('http://a.test/')['popup'];
    $en = siteProp('http://a.test/en')['popup'];

    expect($popup['title'])->toBe('Pendaftaran dibuka')
        ->and($popup['html'])->toContain('<strong>sekarang</strong>')->not->toContain('script')->not->toContain('javascript')
        ->and($popup['image'])->toBe('/aset/merek/popup.webp')
        ->and($popup['button'])->toBe(['label' => 'Lihat selengkapnya', 'url' => 'https://info.example', 'external' => true])
        ->and($popup['frequency'])->toBe('once')
        ->and($en['title'])->toBe('Registration open')
        ->and($en['html'])->toBe($popup['html'])
        ->and($en['version'])->toBe($popup['version'])
        ->and(siteProp('http://a.test/jadwal')['popup'])->toBeNull()
        ->and(siteProp('http://b.test/')['popup'])->toBeNull();

    schoolSetting('a', 'site.popup.body', ['id' => 'Teks baru']);
    expect(siteProp('http://a.test/')['popup']['version'])->not->toBe($popup['version']);
});

it('turns popup text into a small HTML subset', function (): void {
    expect(Popup::html("Baris satu\nbaris dua\n\n- satu\n- dua\n\n# Judul\n\n<img src=x onerror=alert(1)>"))
        ->toBe("<p>Baris satu<br>\nbaris dua</p>\n<ul>\n<li>satu</li>\n<li>dua</li>\n</ul>\nJudul")
        ->and(Popup::html('  '))->toBe('');
});

it('shows the visitor counter only when the counts exist', function (): void {
    app()->bind(VisitorCounts::class, fn (): VisitorCounts => new class implements VisitorCounts
    {
        public function footer(): array
        {
            return ['today' => 12, 'month' => 3400, 'total' => 1234567];
        }
    });

    expect(siteProp('http://a.test/')['visitors'])->toBe([
        'today' => '12',
        'month' => '3.400',
        'total' => '1.234.567',
        'labels' => ['today' => 'Hari ini', 'month' => 'Bulan ini', 'total' => 'Total'],
    ]);
});

it('leaves pages out of the menu without closing them', function (): void {
    schoolSetting('a', 'site.menu', ['jadwal']);

    $site = siteProp('http://a.test/persyaratan');

    expect(array_column($site['nav'], 'url'))->toBe(['/', '/jadwal'])
        ->and(array_column($site['footerLinks'], 'href'))->toBe(['/panduan-pendaftaran'])
        ->and(array_column(siteProp('http://b.test/')['nav'], 'url'))->toContain('/persyaratan');

    schoolSetting('a', 'site.menu', []);
    expect(array_column(siteProp('http://a.test/')['nav'], 'url'))->toBe(['/']);
});

it('shows the footer text of the school in the page language', function (): void {
    schoolSetting('a', 'site.footer_text', ['id' => 'Hubungi kami setiap hari kerja', 'en' => 'Reach us on working days']);
    schoolSetting('a', 'school.languages', ['id', 'en', 'ar']);

    expect(siteProp('http://a.test/')['footerText'])->toBe('Hubungi kami setiap hari kerja')
        ->and(siteProp('http://a.test/en')['footerText'])->toBe('Reach us on working days')
        ->and(siteProp('http://a.test/ar')['footerText'])->toBe('Hubungi kami setiap hari kerja')
        ->and(siteProp('http://b.test/')['footerText'])->toBe('');
});

it('uses the ticker speed of the school', function (): void {
    schoolSetting('a', 'site.ticker.enabled', true);
    schoolSetting('a', 'site.ticker.interval_seconds', 12);
    school('a');
    SiteNewsItem::factory()->create();
    School::forgetCurrent();

    expect(siteProp('http://a.test/')['ticker']['interval'])->toBe(12000);
});

it('shows the popup only inside its window, with the chosen frequency and button text', function (): void {
    schoolSetting('a', 'site.popup.enabled', true);
    schoolSetting('a', 'site.popup.title', ['id' => 'Pendaftaran dibuka']);
    schoolSetting('a', 'site.popup.link_url', '/daftar');
    schoolSetting('a', 'site.popup.frequency', 'daily');
    schoolSetting('a', 'site.popup.button_label', ['id' => 'Daftar sekarang']);
    schoolSetting('a', 'site.popup.starts_at', '2027-03-10T01:00:00Z');
    schoolSetting('a', 'site.popup.ends_at', '2027-03-12T01:00:00Z');

    Date::setTestNow('2027-03-10 00:59:59');
    expect(siteProp('http://a.test/')['popup'])->toBeNull();

    Date::setTestNow('2027-03-11 00:00:00');
    $popup = siteProp('http://a.test/')['popup'];
    expect($popup['frequency'])->toBe('daily')
        ->and($popup['preview'])->toBeFalse()
        ->and($popup['button'])->toBe(['label' => 'Daftar sekarang', 'url' => '/daftar', 'external' => false]);

    Date::setTestNow('2027-03-12 01:00:01');
    expect(siteProp('http://a.test/')['popup'])->toBeNull();
});

it('previews a switched-off popup only for staff who manage the website', function (): void {
    schoolSetting('a', 'site.popup.title', ['id' => 'Masih rancangan']);
    $url = 'http://a.test/?popup=pratinjau';

    expect(siteProp($url)['popup'])->toBeNull();

    school('a');
    $viewer = StaffAccounts::make([], ['laporan.view']);
    $editor = StaffAccounts::make([], ['situs.kelola']);
    School::forgetCurrent();

    $this->actingAs($viewer, 'web');
    expect(siteProp($url)['popup'])->toBeNull();

    $this->actingAs($editor, 'web');
    expect(siteProp($url)['popup'])->toMatchArray(['title' => 'Masih rancangan', 'preview' => true]);

    $this->actingAs($editor, 'web');
    expect(siteProp('http://a.test/')['popup'])->toBeNull();
});
