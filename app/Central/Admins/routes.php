<?php

declare(strict_types=1);

use App\Central\Admins\Http\AdminAccountController;
use App\Central\Admins\Http\AdminController;
use App\Tenancy\DomainSchoolFinder;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;

/*
 * "Admin platform" (D-206, D-207): Platform Admin accounts, on the central hosts only. Loaded by
 * App\Central\Admins\AdminsServiceProvider. Names are given on the first central host only, so they stay unique
 * for `route:cache`; the pages and controllers use paths. Every route has an entry in tests/Isolation/RouteCoverage.php.
 */
foreach (array_values(resolve(DomainSchoolFinder::class)->centralHosts()) as $index => $centralHost) {
    $as = static fn (RoutingRoute $route, string $name): RoutingRoute => $index === 0 ? $route->name('platform.admin.'.$name) : $route;

    Route::domain($centralHost)
        ->middleware(['web', 'central', 'auth:platform', 'lang:AdminPlatform'])
        ->prefix('admin-platform')
        ->group(static function () use ($as): void {
            $as(Route::get('/', [AdminController::class, 'index']), 'index');
            $as(Route::get('tambah', [AdminController::class, 'create']), 'create');
            $as(Route::post('/', [AdminController::class, 'store'])->middleware('throttle:20,1'), 'store');

            Route::whereNumber('admin')->group(static function () use ($as): void {
                $as(Route::get('{admin}/ubah', [AdminController::class, 'edit']), 'edit');
                $as(Route::put('{admin}', [AdminController::class, 'update'])->middleware('throttle:20,1'), 'update');
                $as(Route::post('{admin}/nonaktifkan', [AdminAccountController::class, 'deactivate'])->middleware('throttle:20,1'), 'deactivate');
                $as(Route::post('{admin}/aktifkan', [AdminAccountController::class, 'activate'])->middleware('throttle:20,1'), 'activate');
                $as(Route::post('{admin}/kata-sandi', [AdminAccountController::class, 'resetPassword'])->middleware('throttle:20,1'), 'reset-password');
                $as(Route::delete('{admin}/verifikasi-dua-langkah', [AdminAccountController::class, 'disableTwoFactor'])->middleware('throttle:20,1'), 'two-factor.destroy');
            });
        });
}
