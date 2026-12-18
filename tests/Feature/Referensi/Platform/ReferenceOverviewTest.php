<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Referensi\Http\Controllers\Platform\ReferenceOverviewController;
use App\Modules\Referensi\Models\ReferenceVersion;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Platform Admin page of the reference database (GET /referensi on the central hosts) against the shared reference
 * fixtures (tests/Support/ReferenceFixtures.php). The `platform` guard arrives with R5: until then the tests set up
 * a temporary one, and EnsurePlatformAdmin answers 404 without it.
 */
const PLATFORM_REFERENSI = 'http://localhost/referensi';

beforeEach(function (): void {
    $this->withoutVite();
});

function actAsPlatformAdmin(): void
{
    config(['auth.guards.platform' => ['driver' => 'session', 'provider' => 'users']]);

    test()->actingAs((new User)->forceFill(['id' => 1, 'name' => 'Admin Platform Contoh']), 'platform');
}

it('is hidden without the platform guard, from guests and from a staff session', function (): void {
    config(['auth.guards.platform' => null]);
    $this->get(PLATFORM_REFERENSI)->assertNotFound();

    config(['auth.guards.platform' => ['driver' => 'session', 'provider' => 'users']]);
    $this->get(PLATFORM_REFERENSI)->assertNotFound();

    $this->actingAs((new User)->forceFill(['id' => 2, 'name' => 'Staf Contoh']));
    $this->get(PLATFORM_REFERENSI)->assertNotFound();
});

it('shows the dataset versions, the counts per level and how to update', function (): void {
    actAsPlatformAdmin();

    $this->get(PLATFORM_REFERENSI)
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Referensi/Platform/Index')
            ->where('title', 'Data referensi')
            ->where('versions.0.dataset', 'sekolah-sd-mi')
            ->where('versions.1.dataset', 'wilayah')
            ->where('versions.1.version', 'fixture')
            ->where('counts.regions', [
                ['level' => '1', 'label' => 'Provinsi', 'count' => 2],
                ['level' => '2', 'label' => 'Kabupaten/Kota', 'count' => 3],
                ['level' => '3', 'label' => 'Kecamatan', 'count' => 4],
                ['level' => '4', 'label' => 'Desa/Kelurahan', 'count' => 6],
            ])
            ->where('counts.schools', [
                ['level' => 'sd', 'label' => 'SD', 'count' => 5],
                ['level' => 'mi', 'label' => 'MI', 'count' => 3],
            ])
            ->where('counts.inactiveSchools', 0)
            ->where('importCommand', 'php artisan referensi:import')
            ->where('search', null)
            ->where('t.ReferensiPlatform.update.title', 'Cara memperbarui data'));
});

it('keeps the counts in the central cache under the dataset versions', function (): void {
    actAsPlatformAdmin();
    $key = ReferenceOverviewController::cacheKey(ReferenceVersion::query()->orderBy('dataset')->get());
    Cache::forget($key);

    $this->get(PLATFORM_REFERENSI)->assertOk();

    expect(Cache::get($key))->toMatchArray(['inactive' => 0]);

    Cache::put($key, ['regions' => [1 => 99], 'schools' => ['mi' => 7], 'inactive' => 1], 60);

    $this->get(PLATFORM_REFERENSI)
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('counts.regions.0.count', 99)
            ->where('counts.regions.1.count', 0)
            ->where('counts.schools', [['level' => 'mi', 'label' => 'MI', 'count' => 7]])
            ->where('counts.inactiveSchools', 1));

    Cache::forget($key);
});

it('searches regions and national schools by name or NPSN', function (): void {
    actAsPlatformAdmin();

    $this->get(PLATFORM_REFERENSI.'?q=berta')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('search.query', 'berta')
            ->where('search.regions.0.code', '33.04.01.2001')
            ->where('search.regions.0.path', 'Berta, Susukan, Kabupaten Banjarnegara, Jawa Tengah')
            ->where('search.schools', fn ($schools): bool => collect($schools)->pluck('name')->sort()->values()->all() === ['SD Negeri 1 Berta', 'SD Negeri 2 Berta'])
            ->where('search.schools.0.level', 'SD')
            ->where('search.schools.0.status', 'Negeri')
            ->where('search.schools.0.active', true));

    $this->get(PLATFORM_REFERENSI.'?q=99000003')
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('search.schools.0.name', 'MI Contoh Derik')
            ->where('search.schools.0.npsn', '99000003'));

    $this->get(PLATFORM_REFERENSI.'?q=be')
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('search.regions', [])
            ->where('search.schools', []));
});

it('answers only GET, on the central hosts, ahead of every school route', function (): void {
    $routes = array_values(resolve('router')->getRoutes()->getRoutes());
    $positions = [];
    $firstSchool = null;

    foreach ($routes as $index => $route) {
        if ($route->uri() === 'referensi' && $route->getDomain() !== null) {
            $positions[] = $index;
            expect($route->methods())->toBe(['GET', 'HEAD'])
                ->and($route->gatherMiddleware())->toContain('central');
        }

        if ($firstSchool === null && in_array('school', $route->gatherMiddleware(), true)) {
            $firstSchool = $index;
        }
    }

    expect($positions)->toHaveCount(2)
        ->and(max($positions))->toBeLessThan($firstSchool)
        ->and(collect($routes)->filter(fn (Route $route): bool => $route->getName() === 'platform.referensi.index'))->toHaveCount(1);
});
