<?php

declare(strict_types=1);

use App\Central\Schools\Http\ProvisioningController;
use App\Central\Schools\Http\SchoolController;
use App\Central\Schools\Http\SchoolStatusController;
use App\Tenancy\DomainSchoolFinder;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;

/*
 * "Sekolah" (D-203, D-219): schools on the platform and their provisioning, on the central hosts only. Loaded by
 * App\Central\Schools\SchoolsServiceProvider. Names are given on the first central host only, so they stay unique
 * for `route:cache`; the pages and controllers use paths. Every route has an entry in tests/Isolation/RouteCoverage.php.
 */
foreach (array_values(resolve(DomainSchoolFinder::class)->centralHosts()) as $index => $centralHost) {
    $as = static fn (RoutingRoute $route, string $name): RoutingRoute => $index === 0 ? $route->name('platform.sekolah.'.$name) : $route;

    Route::domain($centralHost)
        ->middleware(['web', 'central', 'auth:platform', 'lang:PlatformSekolah'])
        ->prefix('sekolah')
        ->group(static function () use ($as): void {
            $as(Route::get('/', [SchoolController::class, 'index']), 'index');
            $as(Route::get('baru', [SchoolController::class, 'create']), 'create');
            $as(Route::post('/', [SchoolController::class, 'store'])->middleware('throttle:20,1'), 'store');
            $as(Route::get('{school:slug}', [SchoolController::class, 'show']), 'show');
            $as(Route::post('{school:slug}/provisioning/ulangi', [ProvisioningController::class, 'retry'])->middleware('throttle:20,1'), 'provisioning.retry');
            $as(Route::post('{school:slug}/provisioning/kata-sandi', [ProvisioningController::class, 'revealPassword'])->middleware('throttle:20,1'), 'provisioning.password');
            $as(Route::post('{school:slug}/tangguhkan', [SchoolStatusController::class, 'suspend'])->middleware('throttle:20,1'), 'suspend');
            $as(Route::post('{school:slug}/aktifkan', [SchoolStatusController::class, 'activate'])->middleware('throttle:20,1'), 'activate');
            $as(Route::post('{school:slug}/arsipkan', [SchoolStatusController::class, 'archive'])->middleware('throttle:20,1'), 'archive');
        });
}
