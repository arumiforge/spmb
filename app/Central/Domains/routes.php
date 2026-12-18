<?php

declare(strict_types=1);

use App\Central\Domains\DomainProof;
use App\Central\Domains\Http\DomainController;
use App\Central\Domains\Http\DomainProofController;
use App\Tenancy\DomainSchoolFinder;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;

/*
 * Domains of a school (D-166, D-220), loaded by App\Central\Domains\DomainsServiceProvider. The Platform Admin pages
 * are on the central hosts only, named on the first central host (unique names for `route:cache`). The proof route
 * is on every school host. Every route has an entry in tests/Isolation/RouteCoverage.php.
 */
foreach (array_values(resolve(DomainSchoolFinder::class)->centralHosts()) as $index => $centralHost) {
    $as = static fn (RoutingRoute $route, string $name): RoutingRoute => $index === 0 ? $route->name('platform.sekolah.domain.'.$name) : $route;

    Route::domain($centralHost)
        ->middleware(['web', 'central', 'auth:platform', 'lang:PlatformDomain'])
        ->prefix('sekolah/{school:slug}/domain')
        ->scopeBindings()
        ->group(static function () use ($as): void {
            $as(Route::get('/', [DomainController::class, 'index']), 'index');
            $as(Route::post('/', [DomainController::class, 'store'])->middleware('throttle:20,1'), 'store');

            Route::whereNumber('domain')->group(static function () use ($as): void {
                $as(Route::post('{domain}/periksa', [DomainController::class, 'check'])->middleware('throttle:10,1'), 'check');
                $as(Route::post('{domain}/hubungkan', [DomainController::class, 'connect'])->middleware('throttle:10,1'), 'connect');
                $as(Route::post('{domain}/utama', [DomainController::class, 'primary'])->middleware('throttle:20,1'), 'primary');
                $as(Route::delete('{domain}', [DomainController::class, 'destroy'])->middleware('throttle:20,1'), 'destroy');
            });
        });
}

// Proof of the current school for the domain checklist; no session, cookies or Inertia (no `web` group).
Route::middleware('school')->get(DomainProof::PATH, DomainProofController::class)->name('sekolah.bukti-domain');
