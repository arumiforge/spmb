<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Pengumuman\Models\Announcement;
use App\Platform\Modules\ModuleManager;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/*
 * "Pengumuman" in the public menu, the footer links, the sitemap and the guide (R17): only while the module is on
 * and an announcement is visible now.
 */

beforeEach(function (): void {
    $this->withoutVite();
    school('a');
    resolve(ModuleManager::class)->enable('pengumuman');
});

/** @return array<string, mixed> the page props of a visitor on school A */
function announcementMenuProps(string $path = '/'): array
{
    School::forgetCurrent();
    $props = [];
    test()->get('http://a.test'.$path)->assertOk()->assertInertia(function (Assert $page) use (&$props): Assert {
        $props = $page->toArray()['props'];

        return $page;
    });
    school('a');

    /** @var array<string, mixed> $props */
    return $props;
}

function announcementSitemap(): string
{
    School::forgetCurrent();
    $xml = (string) test()->get('http://a.test/sitemap.xml')->assertOk()->getContent();
    school('a');

    return $xml;
}

it('shows the page last in the menu, the footer links and the sitemap while an announcement is visible', function (): void {
    Announcement::factory()->live()->create();

    $props = announcementMenuProps();
    expect(last($props['site']['nav']))->toMatchArray(['label' => 'Pengumuman', 'url' => '/pengumuman', 'active' => false])
        ->and(array_column($props['site']['footerLinks'], 'href'))->toBe(['/panduan-pendaftaran', '/pengumuman'])
        ->and(announcementSitemap())->toContain('<loc>http://a.test/pengumuman</loc>')
        ->and(last(announcementMenuProps('/pengumuman')['site']['nav'])['active'])->toBeTrue();
});

it('uses the page language', function (string $locale, string $label): void {
    schoolSetting('a', 'school.languages', ['id', 'en', 'ar']);
    Announcement::factory()->live()->create();

    expect(last(announcementMenuProps('/'.$locale)['site']['nav']))->toMatchArray(['label' => $label, 'url' => '/'.$locale.'/pengumuman']);
})->with(['en' => ['en', 'Announcements'], 'ar' => ['ar', 'الإعلانات']]);

it('hides the page while nothing is visible and shows it when the publish time passes', function (): void {
    Announcement::factory()->create();
    Announcement::factory()->scheduled(now()->addMinutes(10))->create();

    expect(array_column(announcementMenuProps()['site']['nav'], 'url'))->not->toContain('/pengumuman')
        ->and(announcementSitemap())->not->toContain('/pengumuman');

    $this->travel(11)->minutes();

    expect(array_column(announcementMenuProps()['site']['nav'], 'url'))->toContain('/pengumuman')
        ->and(announcementSitemap())->toContain('/pengumuman');
});

it('hides the page while the module is off, and keeps it while Situs is off', function (): void {
    Announcement::factory()->live()->create();
    resolve(ModuleManager::class)->disable('situs');
    expect(array_column(announcementMenuProps()['site']['nav'], 'url'))->toBe(['/', '/pengumuman']);

    resolve(ModuleManager::class)->disable('pengumuman');
    expect(array_column(announcementMenuProps()['site']['nav'], 'url'))->toBe(['/'])
        ->and(announcementSitemap())->not->toContain('/pengumuman');
});

it('follows the menu choice of the school and stays reachable', function (): void {
    Announcement::factory()->live()->create();
    schoolSetting('a', 'site.menu', ['jadwal']);

    $props = announcementMenuProps('/pengumuman');
    expect(array_column($props['site']['nav'], 'url'))->toBe(['/', '/jadwal'])
        ->and(announcementSitemap())->toContain('/pengumuman');
});

it('hides a footer link of the school to the page while nothing is visible', function (): void {
    schoolSetting('a', 'site.footer_links', [['label' => 'Kabar', 'url' => '/pengumuman'], ['label' => 'Jadwal', 'url' => '/jadwal']]);
    expect(array_column(announcementMenuProps()['site']['footerLinks'], 'href'))->toBe(['/jadwal']);

    Announcement::factory()->live()->create();
    expect(array_column(announcementMenuProps()['site']['footerLinks'], 'href'))->toBe(['/pengumuman', '/jadwal']);
});

it('asks the database once per page', function (): void {
    Announcement::factory()->live()->create();
    $asked = 0;
    DB::listen(function ($query) use (&$asked): void {
        $asked += (int) str_contains($query->sql, 'from "announcements"');
    });

    announcementMenuProps();
    expect($asked)->toBe(1);
});

it('lets search engines list the pages, with the text of the announcement', function (): void {
    app()['env'] = 'production';
    $announcement = Announcement::factory()->live()->create(['title' => ['id' => 'Tes dimulai'], 'body' => ['id' => 'Datang **pagi**.']]);

    expect(announcementMenuProps('/pengumuman')['seo'])->toMatchArray(['title' => 'Pengumuman', 'robots' => 'index, follow'])
        ->and(announcementMenuProps('/pengumuman/'.$announcement->slug)['seo'])->toMatchArray(['title' => 'Tes dimulai', 'description' => 'Datang pagi.', 'robots' => 'index, follow']);

    $announcement->delete();
    expect(announcementMenuProps('/pengumuman')['seo']['robots'])->toBe('noindex, nofollow');
});

it('tells families what to do on the day of the results only while the module is on', function (): void {
    expect(announcementMenuProps('/panduan-pendaftaran')['guide'])->toMatchArray(['resultStatusUrl' => '/cek-status', 'announcementsUrl' => null]);

    Announcement::factory()->live()->create();
    expect(announcementMenuProps('/panduan-pendaftaran')['guide']['announcementsUrl'])->toBe('/pengumuman');

    resolve(ModuleManager::class)->disable('pengumuman');
    expect(announcementMenuProps('/panduan-pendaftaran')['guide'])->toMatchArray(['resultStatusUrl' => null, 'announcementsUrl' => null]);
});

it('lets the school choose the page for its menu', function (): void {
    Announcement::factory()->live()->create();
    $this->actingAs(StaffAccounts::make(SchoolRole::AdminSekolah), 'web')->get('http://a.test/admin/situs/footer')->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page->where('pages.4', ['key' => 'pengumuman', 'path' => '/pengumuman', 'label' => 'Pengumuman', 'open' => true]));
});
