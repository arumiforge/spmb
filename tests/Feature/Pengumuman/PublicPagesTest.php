<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Pengumuman\Http\Controllers\Publik\PengumumanController;
use App\Modules\Pengumuman\Models\Announcement;
use App\Platform\Modules\ModuleManager;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Results;

/*
 * The public pages /pengumuman and /pengumuman/<slug> (R17, D-156): only what the public may read now, in three
 * languages, and never a name or a number of applicants.
 */

beforeEach(function (): void {
    $this->withoutVite();
    school('a');
    resolve(ModuleManager::class)->enable('pengumuman');
    schoolSetting('a', 'school.languages', ['id', 'en', 'ar']);
});

/** A visitor's request on the host of school A; rows are made while the school is current. */
function announcementVisit(string $path): TestResponse
{
    School::forgetCurrent();
    $response = test()->get('http://a.test'.$path);
    school('a');

    return $response;
}

/** @return array<string, mixed> */
function announcementPageProps(string $path): array
{
    $props = [];
    announcementVisit($path)->assertOk()->assertInertia(function (Assert $page) use (&$props): Assert {
        $props = $page->toArray()['props'];

        return $page;
    });

    /** @var array<string, mixed> $props */
    return $props;
}

it('lists the visible announcements, newest publish time first', function (): void {
    Announcement::factory()->live()->create(['slug' => 'lama', 'publish_at' => now()->subDays(3)]);
    Announcement::factory()->live()->create(['slug' => 'baru', 'publish_at' => now()->subMinute()]);
    Announcement::factory()->scheduled(now()->addHour())->create(['slug' => 'nanti']);
    Announcement::factory()->create(['slug' => 'draf']);

    $props = announcementPageProps('/pengumuman');

    expect(array_column($props['list']['items'], 'slug'))->toBe(['baru', 'lama'])
        ->and($props['list']['lastPage'])->toBe(1)
        ->and($props['list']['nextUrl'])->toBeNull();
});

it('shows a scheduled announcement as soon as its time passes', function (): void {
    $announcement = Announcement::factory()->scheduled(now()->addHour())->create();

    announcementVisit('/pengumuman/'.$announcement->slug)->assertNotFound();
    $this->travel(61)->minutes();
    announcementVisit('/pengumuman/'.$announcement->slug)->assertOk();
    expect(announcementPageProps('/pengumuman')['list']['items'])->toHaveCount(1);
});

it('answers 404 for a draft, a deleted announcement and an unknown address', function (): void {
    $draft = Announcement::factory()->create();
    $deleted = Announcement::factory()->live()->create();
    $deleted->delete();

    announcementVisit('/pengumuman/'.$draft->slug)->assertNotFound();
    announcementVisit('/pengumuman/'.$deleted->slug)->assertNotFound();
    announcementVisit('/pengumuman/tidak-ada')->assertNotFound();
});

it('shows an announcement in the page language and falls back to Indonesian', function (string $prefix, string $title, string $body, string $month): void {
    $this->travelTo('2027-03-10 05:00:00');
    $announcement = Announcement::factory()->live()->create([
        'slug' => 'kabar',
        'title' => ['id' => 'Kabar sekolah', 'en' => 'School news'],
        'body' => ['id' => 'Isi *kabar*', 'en' => 'News *text*'],
    ]);

    $article = announcementPageProps($prefix.'/pengumuman/'.$announcement->slug);

    expect($article['article'])->toMatchArray(['title' => $title, 'isoDate' => '2027-03-10', 'listUrl' => $prefix.'/pengumuman', 'checkStatusUrl' => $prefix.'/cek-status', 'isResult' => false])
        ->and($article['article']['html'])->toContain($body)
        ->and($article['article']['date'])->toContain($month)
        ->and($article['seo']['title'])->toBe($title)
        ->and($article['t']['PengumumanPublik'])->toHaveKeys(['title', 'resultHint'])
        ->and(announcementPageProps($prefix.'/pengumuman')['list']['items'][0])->toMatchArray(['title' => $title, 'url' => $prefix.'/pengumuman/kabar']);
})->with([
    'id' => ['', 'Kabar sekolah', '<em>kabar</em>', 'Maret'],
    'en' => ['/en', 'School news', '<em>text</em>', 'March'],
    'ar' => ['/ar', 'Kabar sekolah', '<em>kabar</em>', 'مارس'],
]);

it('writes the date in the time zone of the school', function (): void {
    schoolSetting('a', 'school.timezone', 'Asia/Jayapura');
    $this->travelTo('2027-03-11 02:00:00');
    $announcement = Announcement::factory()->live()->create(['publish_at' => '2027-03-10 15:30:00']);

    expect(announcementPageProps('/pengumuman/'.$announcement->slug)['article'])->toMatchArray(['date' => '11 Maret 2027', 'isoDate' => '2027-03-11']);
});

it('never names a child or counts results, and points to Cek Status', function (): void {
    [$registration, $second] = Results::applicants(2);
    Results::outcomes();
    $announcement = Announcement::factory()->forYear($registration->academic_year_id)->result()->live()->create();
    Results::published($registration, $announcement)->update(['note' => 'Catatan rahasia keluarga']);
    Results::published($second, $announcement);

    foreach (['/pengumuman', '/pengumuman/'.$announcement->slug] as $path) {
        announcementVisit($path)->assertOk()
            ->assertDontSee($registration->student->full_name)
            ->assertDontSee($registration->registration_number)
            ->assertDontSee('Catatan rahasia keluarga')
            ->assertDontSee('results');
    }

    $article = announcementPageProps('/pengumuman/'.$announcement->slug)['article'];
    expect(array_keys($article))->toBe(['title', 'html', 'date', 'isoDate', 'isResult', 'listUrl', 'checkStatusUrl'])
        ->and($article)->toMatchArray(['isResult' => true, 'checkStatusUrl' => '/cek-status'])
        ->and(array_keys(announcementPageProps('/pengumuman')['list']['items'][0]))->toBe(['slug', 'title', 'excerpt', 'date', 'isoDate', 'isResult', 'url']);
});

it('sends no script or unsafe link from the text', function (): void {
    $announcement = Announcement::factory()->live()->create(['body' => ['id' => "Halo <script>alert(1)</script>\n\n[klik](javascript:alert(2)) <img src=x onerror=alert(3)>"]]);

    $props = announcementPageProps('/pengumuman/'.$announcement->slug);
    expect($props['article']['html'])->not->toContain('<script')->not->toContain('javascript:')->not->toContain('<img')
        ->and((string) $props['seo']['description'])->not->toContain('<script');
});

it('shows ten a page and links the pages next to it', function (): void {
    foreach (range(1, PengumumanController::PER_PAGE + 1) as $i) {
        Announcement::factory()->live()->create(['slug' => 'kabar-'.$i, 'publish_at' => now()->subHours($i)]);
    }

    $first = announcementPageProps('/en/pengumuman')['list'];
    $second = announcementPageProps('/en/pengumuman?halaman=2')['list'];

    expect($first['items'])->toHaveCount(10)
        ->and($first)->toMatchArray(['page' => 1, 'lastPage' => 2, 'previousUrl' => null, 'nextUrl' => '/en/pengumuman?halaman=2'])
        ->and(array_column($second['items'], 'slug'))->toBe(['kabar-11'])
        ->and($second)->toMatchArray(['page' => 2, 'previousUrl' => '/en/pengumuman?halaman=1', 'nextUrl' => null]);

    announcementVisit('/pengumuman?halaman=3')->assertNotFound();
    announcementVisit('/pengumuman?halaman=abc')->assertOk();
});

it('stays open and friendly while nothing is announced', function (): void {
    expect(announcementPageProps('/pengumuman')['list'])->toMatchArray(['items' => [], 'page' => 1, 'lastPage' => 1]);
});

it('answers 404 while the module is off', function (): void {
    $announcement = Announcement::factory()->live()->create();
    resolve(ModuleManager::class)->disable('pengumuman');

    announcementVisit('/pengumuman')->assertNotFound();
    announcementVisit('/pengumuman/'.$announcement->slug)->assertNotFound();
});

it('renders both pages on the server', function (): void {
    $announcement = Announcement::factory()->live()->create();
    config(['inertia.ssr.enabled' => true, 'inertia.ssr.ensure_bundle_exists' => false]);
    Http::fake(['*' => Http::response(['head' => [], 'body' => '<div id="app">SSR</div>'])]);

    announcementVisit('/pengumuman')->assertOk()->assertSeeHtml('<div id="app">SSR</div>');
    announcementVisit('/ar/pengumuman/'.$announcement->slug)->assertOk()->assertSeeHtml('<div id="app">SSR</div>');
    Http::assertSentCount(2);
});
