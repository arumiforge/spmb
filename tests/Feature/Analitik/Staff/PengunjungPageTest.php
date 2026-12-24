<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Http\Frontend\PublicRoute;
use App\Models\User;
use App\Modules\Analitik\Models\AnalyticsBreakdown;
use App\Modules\Analitik\Models\AnalyticsDay;
use App\Modules\Analitik\Staff\Support\PublicPageNames;
use App\Platform\Modules\ModuleManager;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

require_once __DIR__.'/../../Pendaftaran/Form/Support.php';

const PENGUNJUNG_URL = 'http://a.test/admin/pengunjung';

/** @param array<string, array{0: int, 1: int}> $days date => [visitors, page views] */
function pengunjungDays(array $days): void
{
    foreach ($days as $date => [$visitors, $views]) {
        AnalyticsDay::query()->create(['date' => $date, 'visitors' => $visitors, 'page_views' => $views]);
    }
}

function pengunjungGroup(string $date, string $dimension, string $value, int $views): void
{
    AnalyticsBreakdown::query()->toBase()->insert(['date' => $date, 'dimension' => $dimension, 'value' => $value, 'views' => $views]);
}

function pengunjungStaff(SchoolRole $role = SchoolRole::AdminSekolah): User
{
    $user = StaffAccounts::make($role);
    School::forgetCurrent();

    return $user;
}

/** @return array<string, mixed> */
function pengunjungProps(User $user, string $query = ''): array
{
    $props = [];
    test()->actingAs($user, 'web')->get(PENGUNJUNG_URL.$query)->assertOk()
        ->assertInertia(function (Assert $page) use (&$props): void {
            $page->component('Analitik/Pengunjung');
            $props = $page->toArray()['props'];
        });

    return $props;
}

/** @param  array<string, mixed>  $props
 * @return array<string, int> */
function pengunjungRows(array $props, string $key): array
{
    return array_column(collect($props['breakdowns'])->firstWhere('key', $key)['rows'], 'value', 'label');
}

beforeEach(function (): void {
    School::forgetCurrent();
    // 18:00 UTC is already 10 March in Jakarta, the schools' time zone.
    $this->travelTo(CarbonImmutable::parse('2027-03-09 18:00:00', 'UTC'));
});

it('shows today, the range and every day of it', function (string $preset): void {
    formSchool('a', $preset);
    pengunjungDays(['2027-03-03' => [99, 200], '2027-03-04' => [4, 9], '2027-03-08' => [10, 31], '2027-03-10' => [3, 5]]);

    $props = pengunjungProps(pengunjungStaff(), '?rentang=7');

    expect($props['title'])->toBe('Pengunjung situs')
        ->and($props['range'])->toMatchArray(['key' => '7', 'from' => '2027-03-04', 'until' => '2027-03-10', 'days' => 7, 'error' => null])
        ->and($props['today'])->toBe(['visitors' => 3, 'views' => 5])
        ->and($props['totals'])->toBe(['visitors' => 17, 'views' => 45])
        ->and($props['empty'])->toBeFalse()
        ->and($props['days'])->toBe([
            ['date' => '2027-03-04', 'visitors' => 4, 'views' => 9],
            ['date' => '2027-03-05', 'visitors' => 0, 'views' => 0],
            ['date' => '2027-03-06', 'visitors' => 0, 'views' => 0],
            ['date' => '2027-03-07', 'visitors' => 0, 'views' => 0],
            ['date' => '2027-03-08', 'visitors' => 10, 'views' => 31],
            ['date' => '2027-03-09', 'visitors' => 0, 'views' => 0],
            ['date' => '2027-03-10', 'visitors' => 3, 'views' => 5],
        ]);
})->with(['umum', 'demo']);

it('sums each range of the address', function (string $query, int $visitors, int $days): void {
    school('a')->makeCurrent();
    pengunjungDays([
        '2026-12-20' => [1000, 1000], '2027-01-01' => [100, 100], '2027-02-20' => [10, 10], '2027-03-10' => [1, 1],
    ]);

    $props = pengunjungProps(pengunjungStaff(), $query);

    expect($props['totals']['visitors'])->toBe($visitors)->and($props['days'])->toHaveCount($days);
})->with([
    'default' => ['', 11, 30],
    '7 days' => ['?rentang=7', 1, 7],
    '30 days' => ['?rentang=30', 11, 30],
    '90 days' => ['?rentang=90', 1111, 90],
    'this year' => ['?rentang=tahun', 111, 69],
    'own dates' => ['?rentang=pilih&dari=2026-12-20&sampai=2027-01-01', 1100, 13],
]);

it('explains a wrong range, keeps the typed dates and shows 30 days', function (): void {
    school('a')->makeCurrent();
    pengunjungDays(['2027-03-10' => [1, 1]]);

    $props = pengunjungProps(pengunjungStaff(), '?rentang=pilih&dari=2027-03-08&sampai=2027-03-01');

    expect($props['range']['key'])->toBe('30')
        ->and($props['range']['error'])->toContain('Tanggal awal harus sebelum')
        ->and($props['range']['fields'])->toBe(['from' => '2027-03-08', 'until' => '2027-03-01'])
        ->and($props['days'])->toHaveCount(30);
});

it('compares with the period before only when that was counted in full', function (): void {
    school('a')->makeCurrent();
    pengunjungDays(['2027-03-01' => [8, 20], '2027-03-10' => [5, 9]]);
    $user = pengunjungStaff();

    // Counting began on 1 March; the previous 7 days began on 25 February.
    expect(pengunjungProps($user, '?rentang=7')['previous'])->toBeNull();

    school('a')->makeCurrent();
    pengunjungDays(['2027-02-01' => [2, 2]]);
    School::forgetCurrent();

    expect(pengunjungProps($user, '?rentang=7')['previous'])->toBe(['visitors' => 8, 'views' => 20])
        // 17 to 19 February was counted, but nobody came.
        ->and(pengunjungProps($user, '?rentang=pilih&dari=2027-02-20&sampai=2027-02-22')['previous'])->toBeNull();
});

it('names pages, origins, devices and languages, and adds up the rest', function (): void {
    school('a')->makeCurrent();
    pengunjungDays(['2027-03-09' => [9, 40], '2027-03-10' => [3, 9]]);
    pengunjungGroup('2027-03-09', 'page', 'beranda', 10);
    pengunjungGroup('2027-03-10', 'page', 'beranda', 5);
    pengunjungGroup('2027-03-10', 'page', 'cek-status', 7);
    pengunjungGroup('2027-03-10', 'page', 'halaman.lama', 2);
    pengunjungGroup('2027-03-10', 'page', 'lainnya', 20);
    pengunjungGroup('2027-01-01', 'page', 'situs.jadwal', 500);
    pengunjungGroup('2027-03-10', 'referrer', 'langsung', 6);
    pengunjungGroup('2027-03-10', 'referrer', 'www.google.com', 8);
    pengunjungGroup('2027-03-10', 'device', 'mobile', 6);
    pengunjungGroup('2027-03-10', 'device', 'desktop', 1);
    pengunjungGroup('2027-03-10', 'language', 'id', 6);
    pengunjungGroup('2027-03-10', 'language', 'ar', 2);

    $props = pengunjungProps(pengunjungStaff(), '?rentang=7');

    expect(pengunjungRows($props, 'page'))->toBe(['Beranda' => 15, 'Cek status' => 7, 'Halaman lain' => 22])
        ->and(pengunjungRows($props, 'referrer'))->toBe(['www.google.com' => 8, 'Langsung' => 6])
        ->and(pengunjungRows($props, 'device'))->toBe(['HP' => 6, 'Komputer' => 1])
        ->and(pengunjungRows($props, 'language'))->toBe(['Indonesia' => 6, 'Arab' => 2]);
});

it('keeps ten origins and puts the smaller ones together last', function (): void {
    school('a')->makeCurrent();
    pengunjungDays(['2027-03-10' => [3, 9]]);

    foreach (range(1, 13) as $number) {
        pengunjungGroup('2027-03-10', 'referrer', sprintf('situs-%02d.example', $number), 100 - $number);
    }

    $rows = pengunjungRows(pengunjungProps(pengunjungStaff()), 'referrer');

    expect($rows)->toHaveCount(11)
        ->and(array_key_first($rows))->toBe('situs-01.example')
        ->and(array_slice($rows, -1))->toBe(['Lainnya' => 89 + 88 + 87]);
});

it('says so when nobody came, ever or in the range', function (): void {
    school('a')->makeCurrent();
    $user = pengunjungStaff();

    expect(pengunjungProps($user))->toMatchArray(['recorded' => false, 'empty' => true, 'breakdowns' => []]);

    school('a')->makeCurrent();
    pengunjungDays(['2026-06-01' => [3, 9]]);
    School::forgetCurrent();

    expect(pengunjungProps($user))->toMatchArray(['recorded' => true, 'empty' => true, 'breakdowns' => []]);
});

it('gives every public page a readable name', function (): void {
    $names = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route): bool => in_array('GET', $route->methods(), true)
            && array_intersect(['school', 'locale:id'], $route->gatherMiddleware()) === ['school', 'locale:id'])
        ->map(fn ($route): string => PublicRoute::baseName((string) $route->getName()))
        ->unique()->values();

    expect($names)->not->toBeEmpty();

    expect($names->diff(array_keys(PublicPageNames::LINES))->values()->all())->toBe([]);

    foreach (['id', 'en', 'ar'] as $locale) {
        app()->setLocale($locale);

        foreach (array_keys(PublicPageNames::LINES) as $route) {
            expect(PublicPageNames::label($route))->not->toStartWith('AnalitikAdmin.');
        }
    }
});

it('opens for the leadership without the settings, and not for the committee', function (): void {
    school('a')->makeCurrent();
    $leader = pengunjungStaff(SchoolRole::Pimpinan);
    expect(pengunjungProps($leader)['settings'])->toBeNull();

    school('a')->makeCurrent();
    $admin = pengunjungStaff();
    $settings = pengunjungProps($admin)['settings'];
    expect($settings['values'])->toBe(['footer_counter' => true])
        ->and($settings['action'])->toBe('/admin/pengunjung/pengaturan');

    school('a')->makeCurrent();
    $committee = pengunjungStaff(SchoolRole::Panitia);
    $this->actingAs($committee, 'web')->get(PENGUNJUNG_URL)->assertForbidden();
});

it('asks guests to sign in', function (): void {
    school('a');
    School::forgetCurrent();

    expect($this->get(PENGUNJUNG_URL)->assertRedirect()->headers->get('Location'))->toContain('/masuk');
});

it('is not found when the module is off', function (): void {
    school('a')->makeCurrent();
    resolve(ModuleManager::class)->disable('analitik');
    $user = pengunjungStaff();

    $this->actingAs($user, 'web')->get(PENGUNJUNG_URL)->assertNotFound();
    $this->actingAs($user, 'web')->put(PENGUNJUNG_URL.'/pengaturan', ['footer_counter' => false])->assertNotFound();
});
