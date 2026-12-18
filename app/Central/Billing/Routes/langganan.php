<?php

declare(strict_types=1);

use App\Central\Billing\Http\PlatformRoutes;
use App\Central\Billing\Http\Subscriptions\SubscriptionActionController;
use App\Central\Billing\Http\Subscriptions\SubscriptionController;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;

/*
 * Platform "Langganan" (D-230): every school's subscription, its history and the manual actions, Platform Admin
 * only, on the central hosts. Every route has an entry in tests/Isolation/RouteCoverage.php (R9 Langganan) and a
 * case in tests/Isolation/BillingPlatformIsolationTest.php.
 */
PlatformRoutes::group('BillingLangganan', static function (bool $named): void {
    $as = static fn (RoutingRoute $route, string $name): RoutingRoute => $named ? $route->name('platform.langganan.'.$name) : $route;

    Route::prefix('langganan')->group(static function () use ($as): void {
        $as(Route::get('/', [SubscriptionController::class, 'index']), 'index');
        $as(Route::get('{school:slug}', [SubscriptionController::class, 'show']), 'show');

        foreach ([
            'mulai' => ['start', 'start'],
            'perpanjang' => ['extend', 'extend'],
            'ganti-paket' => ['changePlan', 'plan'],
            'hentikan' => ['suspend', 'suspend'],
            'aktifkan' => ['activate', 'activate'],
            'arsipkan' => ['archive', 'archive'],
        ] as $path => [$method, $name]) {
            $as(Route::post('{school:slug}/'.$path, [SubscriptionActionController::class, $method])->middleware('throttle:20,1'), $name);
        }
    });
});
