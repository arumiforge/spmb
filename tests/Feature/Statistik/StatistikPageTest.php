<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Platform\Modules\ModuleManager;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/Support.php';

const STATISTIK_URL = 'http://a.test/admin/statistik';

/** Values of the fixture students that must never reach the page (D-111, D-126). */
const STATISTIK_SECRETS = ['Rahasia Statistik', '3374000000000123', '0149999123', 'SD Ketik Sendiri'];

/**
 * The Statistik props of a response, without the shared props (menu, user, texts) every admin page carries.
 *
 * @return array<string, mixed>
 */
function statistikProps(Assert $page): array
{
    $props = $page->toArray()['props'];

    return array_intersect_key($props, array_flip(['years', 'year', 'empty', 'tiles', 'sections', 'canDownload', 'url']));
}

/**
 * Every counted value on the page: the tiles and the rows of each breakdown.
 *
 * @param  array<string, mixed>  $props
 * @return list<int|string>
 */
function statistikValues(array $props): array
{
    $values = array_column($props['tiles'], 'value');

    foreach ($props['sections'] as $section) {
        array_push($values, ...array_column($section['rows'], 'value'));
    }

    return $values;
}

/**
 * label => value of one breakdown.
 *
 * @param  array<string, mixed>  $props
 * @return array<string, int|string>
 */
function statistikSection(array $props, string $slug): array
{
    $section = collect($props['sections'])->firstWhere('slug', $slug);

    return array_column($section['rows'], 'value', 'label');
}

beforeEach(function (): void {
    School::forgetCurrent();
});

it('shows the counts of the chosen year with small counts hidden as "< 3"', function (string $preset): void {
    formSchool('a', $preset);
    $year = statistikYear();
    $this->actingAs(statistikStaff(SchoolRole::AdminSekolah), 'web')
        ->get(STATISTIK_URL.'?tahun='.$year->id)
        ->assertOk()
        ->assertInertia(function (Assert $page) use ($year): void {
            $page->component('Statistik/Index')
                ->where('title', 'Statistik pendaftar')
                ->where('breadcrumbs.0.label', 'Statistik pendaftar')
                ->where('year.id', (string) $year->id)
                ->where('empty', false)
                ->where('canDownload', true);

            $props = statistikProps($page);

            expect(array_column($props['tiles'], 'value', 'key'))->toBe([
                'total' => 8, 'active' => 7, 'verified' => 3, 'cancelled' => '< 3', 'online' => '< 3',
            ])
                ->and(statistikSection($props, 'gelombang'))->toBe(['Gelombang 1' => 5, 'Gelombang 2' => '< 3'])
                ->and(statistikSection($props, 'status'))->toBe(['Terdaftar' => 4, 'Terverifikasi' => 3, 'Dibatalkan' => '< 3'])
                ->and(statistikSection($props, 'sekolah-asal'))->toBe([
                    'SD Negeri 1 Berta' => 4, 'SD Negeri 2 Berta' => '< 3', 'Sekolah lain' => '< 3', 'Belum diisi' => '< 3',
                ])
                ->and(statistikSection($props, 'wilayah'))->toBe([
                    'Kabupaten Banjarnegara' => 4, 'Kota Semarang' => '< 3', 'Wilayah lain' => '< 3', 'Belum diisi' => '< 3',
                ])
                ->and(array_sum(array_filter(statistikSection($props, 'kelas'), is_int(...))))->toBe(7);

            foreach (statistikValues($props) as $value) {
                expect($value === '< 3' || (is_int($value) && ($value === 0 || $value >= 3)))->toBeTrue();
            }
        });
})->with(['umum', 'demo']);

it('sends no personal data, only labels and counts', function (): void {
    formSchool('a', 'umum');
    $year = statistikYear();

    $response = $this->actingAs(statistikStaff(SchoolRole::AdminSekolah), 'web')
        ->get(STATISTIK_URL.'?tahun='.$year->id)
        ->assertOk();

    $response->assertInertia(function (Assert $page): void {
        $props = statistikProps($page);

        expect(array_keys($props))->toEqualCanonicalizing(['years', 'year', 'empty', 'tiles', 'sections', 'canDownload', 'url'])
            ->and(array_unique(array_merge(...array_map(array_keys(...), $props['tiles']))))->toBe(['key', 'value']);

        foreach ($props['sections'] as $section) {
            expect(array_keys($section))->toBe(['slug', 'key', 'rows', 'downloadUrl']);

            foreach ($section['rows'] as $row) {
                expect(array_keys($row))->toBe(['label', 'value', 'other']);
            }
        }

        $json = (string) json_encode($props);

        foreach (STATISTIK_SECRETS as $secret) {
            expect($json)->not->toContain($secret);
        }
    });

    foreach (STATISTIK_SECRETS as $secret) {
        expect($response->getContent())->not->toContain($secret);
    }
});

it('defaults to the current year and leaves other years out', function (): void {
    formSchool('a', 'umum');
    $current = statistikYear(current: true);
    $other = statistikYear();
    $count = AcademicYear::query()->count();

    $this->actingAs(statistikStaff(SchoolRole::AdminSekolah), 'web')
        ->get(STATISTIK_URL.'?tahun=bukan-angka')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('year.id', (string) $current->id)
            ->where('tiles.0', ['key' => 'total', 'value' => 8])
            ->where('url', '/admin/statistik')
            ->has('years', $count)
            ->where('years', fn ($years): bool => collect($years)->pluck('value')->contains((string) $other->id)));
});

it('shows the empty state data for a year without registrations', function (): void {
    formSchool('a', 'umum');
    $year = AcademicYear::factory()->create();
    $this->actingAs(statistikStaff(SchoolRole::AdminSekolah), 'web')
        ->get(STATISTIK_URL.'?tahun='.$year->id)
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('empty', true)
            ->where('sections', [])
            ->where('tiles.0', ['key' => 'total', 'value' => 0]));
});

it('works before the school has any academic year', function (): void {
    school('a')->makeCurrent();
    AcademicYear::query()->delete();
    $this->actingAs(statistikStaff(SchoolRole::AdminSekolah), 'web')
        ->get(STATISTIK_URL)
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page->where('year', null)->where('empty', true)->where('years', []));
});

it('lets the leadership view and download', function (): void {
    formSchool('a', 'demo');
    statistikYear(current: true);
    $this->actingAs(statistikStaff(SchoolRole::Pimpinan), 'web')
        ->get(STATISTIK_URL)
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('canDownload', true)
            ->where('sections.0.downloadUrl', fn (string $url): bool => str_starts_with($url, '/admin/statistik/unduh/gelombang?tahun=')));
});

it('hides the download links from staff who may only view', function (): void {
    formSchool('a', 'umum');
    statistikYear(current: true);
    $this->actingAs(statistikStaff([], ['laporan.view']), 'web')
        ->get(STATISTIK_URL)
        ->assertOk()
        ->assertInertia(function (Assert $page): void {
            $page->where('canDownload', false);

            expect(array_column(statistikProps($page)['sections'], 'downloadUrl'))->each->toBeNull();
        });
});

it('refuses staff without the report permission', function (): void {
    school('a');
    $this->actingAs(statistikStaff(SchoolRole::Panitia), 'web')->get(STATISTIK_URL)->assertForbidden();
});

it('asks guests to sign in', function (): void {
    school('a');
    School::forgetCurrent();

    $this->get(STATISTIK_URL)->assertRedirect();
    expect($this->get(STATISTIK_URL)->headers->get('Location'))->toContain('/masuk');
});

it('is not found when the module is off', function (): void {
    school('a')->makeCurrent();
    resolve(ModuleManager::class)->disable('statistik');
    $user = statistikStaff(SchoolRole::AdminSekolah);

    $this->actingAs($user, 'web')->get(STATISTIK_URL)->assertNotFound();
});
