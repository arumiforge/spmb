<?php

declare(strict_types=1);

use App\Central\Billing\Http\Plans\PlanController;
use App\Central\Billing\Http\PlatformRoutes;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;

/*
 * "Paket" (D-230): plans and their limits, Platform Admin only, on the central hosts. Every route has an entry in
 * tests/Isolation/RouteCoverage.php (R9 Paket) and a case in tests/Isolation/BillingPlatformIsolationTest.php.
 */
PlatformRoutes::group('BillingPaket', static function (bool $named): void {
    $as = static fn (RoutingRoute $route, string $name): RoutingRoute => $named ? $route->name('platform.paket.'.$name) : $route;

    Route::prefix('paket')->group(static function () use ($as): void {
        $as(Route::get('/', [PlanController::class, 'index']), 'index');
        $as(Route::get('baru', [PlanController::class, 'create']), 'create');
        $as(Route::post('/', [PlanController::class, 'store'])->middleware('throttle:20,1'), 'store');
        $as(Route::get('{plan}/ubah', [PlanController::class, 'edit'])->whereUuid('plan'), 'edit');
        $as(Route::put('{plan}', [PlanController::class, 'update'])->whereUuid('plan')->middleware('throttle:20,1'), 'update');
        $as(Route::post('{plan}/pensiunkan', [PlanController::class, 'retire'])->whereUuid('plan')->middleware('throttle:20,1'), 'retire');
        $as(Route::post('{plan}/pakai-lagi', [PlanController::class, 'restore'])->whereUuid('plan')->middleware('throttle:20,1'), 'restore');
    });
});
