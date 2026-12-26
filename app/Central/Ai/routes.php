<?php

declare(strict_types=1);

use App\Central\Ai\Http\AiConnectionController;
use App\Tenancy\DomainSchoolFinder;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;

/*
 * "Koneksi AI" (D-278): the platform's AI connections, on the central hosts only. Loaded by AiServiceProvider. Names
 * are given on the first central host only, so they stay unique for `route:cache`; the page uses paths.
 */
foreach (array_values(resolve(DomainSchoolFinder::class)->centralHosts()) as $index => $centralHost) {
    $as = static fn (RoutingRoute $route, string $name): RoutingRoute => $index === 0 ? $route->name($name) : $route;

    Route::domain($centralHost)
        ->middleware(['web', 'central', 'auth:platform', 'lang:PlatformAi'])
        ->prefix('koneksi-ai')
        ->group(static function () use ($as): void {
            $as(Route::get('/', [AiConnectionController::class, 'index']), 'platform.ai.index');

            Route::middleware('throttle:30,1')->group(static function () use ($as): void {
                $as(Route::post('/', [AiConnectionController::class, 'store']), 'platform.ai.store');
                $as(Route::put('urutan', [AiConnectionController::class, 'reorder']), 'platform.ai.reorder');
                $as(Route::put('{connection}', [AiConnectionController::class, 'update'])->whereNumber('connection'), 'platform.ai.update');
                $as(Route::delete('{connection}', [AiConnectionController::class, 'destroy'])->whereNumber('connection'), 'platform.ai.destroy');
                $as(Route::post('{connection}/tes', [AiConnectionController::class, 'test'])->whereNumber('connection'), 'platform.ai.test');
            });
        });
}
