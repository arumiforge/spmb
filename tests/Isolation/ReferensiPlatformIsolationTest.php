<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Models\User;
use App\Modules\Referensi\Http\Controllers\Platform\ReferenceOverviewController;
use App\Modules\Referensi\Models\OriginSchoolLocal;
use App\Modules\Referensi\Models\ReferenceVersion;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Platform Admin reference page (GET /referensi @central): not served on a school's host, shows only the shared
 * reference data (never a school's own origin schools), and caches its counts in the central key space only.
 */
beforeEach(function (): void {
    $this->withoutVite();
    config(['auth.guards.platform' => ['driver' => 'session', 'provider' => 'users']]);
    $this->actingAs((new User)->forceFill(['id' => 1, 'name' => 'Admin Platform Contoh']), 'platform');
});

it('is not served on a school host', function (): void {
    foreach (['a', 'b'] as $key) {
        $this->get('http://'.$key.'.test/referensi')->assertNotFound();
    }

    $this->get('http://localhost/referensi')->assertOk();
});

it('never shows a school\'s own origin schools and keeps its cache central', function (): void {
    school('a')->execute(static function (): void {
        OriginSchoolLocal::query()->create(['name' => 'SD Contoh Berta Milik A', 'npsn' => '98000021', 'level' => 'sd']);
    });
    School::forgetCurrent();

    $key = ReferenceOverviewController::cacheKey(ReferenceVersion::query()->orderBy('dataset')->get());
    Cache::forget($key);

    foreach (['localhost', 'a.test', 'localhost'] as $host) {
        $response = $this->get('http://'.$host.'/referensi?q=berta+milik');

        if ($host !== 'localhost') {
            $response->assertNotFound();

            continue;
        }

        $response->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->where('search.schools', fn ($schools): bool => collect($schools)->doesntContain('name', 'SD Contoh Berta Milik A')));
        expect(School::current())->toBeNull();
    }

    expect(Cache::has($key))->toBeTrue();
    school('a');
    expect(Cache::has($key))->toBeFalse();
    School::forgetCurrent();
    Cache::forget($key);
});
