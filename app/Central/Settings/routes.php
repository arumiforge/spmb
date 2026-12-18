<?php

declare(strict_types=1);

use App\Central\Settings\Http\PlatformSettingsController;
use App\Tenancy\DomainSchoolFinder;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;

/*
 * "Pengaturan platform": the `platform.*` settings (rewrite plan §5.1), on the central hosts only. Loaded by
 * App\Central\Settings\PlatformSettingsServiceProvider. Names are given on the first central host only, so they stay
 * unique for `route:cache`; the page uses paths. Every route has an entry in tests/Isolation/RouteCoverage.php.
 */
foreach (array_values(resolve(DomainSchoolFinder::class)->centralHosts()) as $index => $centralHost) {
    $as = static fn (RoutingRoute $route, string $name): RoutingRoute => $index === 0 ? $route->name($name) : $route;

    Route::domain($centralHost)
        ->middleware(['web', 'central', 'auth:platform', 'lang:PlatformPengaturan'])
        ->prefix('pengaturan-platform')
        ->group(static function () use ($as): void {
            $as(Route::get('/', [PlatformSettingsController::class, 'index']), 'platform.pengaturan');
            $as(Route::put('{group}', [PlatformSettingsController::class, 'update'])->where('group', '[a-z_]+')->middleware('throttle:30,1'), 'platform.pengaturan.update');
        });
}
