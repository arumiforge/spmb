<?php

declare(strict_types=1);

use App\Monitoring\Http\BrowserErrorController;
use App\Tenancy\DomainSchoolFinder;
use Illuminate\Support\Facades\Route;

/*
 * `POST /errors` (D-198, D-222): browser errors, on the central hosts (registered first, bound to each host) and on
 * every school host. Loaded by App\Monitoring\MonitoringServiceProvider; both have an entry in
 * tests/Isolation/RouteCoverage.php. Unnamed on the central hosts, so names stay unique for `route:cache`.
 */
foreach (resolve(DomainSchoolFinder::class)->centralHosts() as $centralHost) {
    Route::domain($centralHost)
        ->middleware(['web', 'central', 'throttle:browser-errors'])
        ->post('/errors', BrowserErrorController::class);
}

Route::middleware(['web', 'school', 'throttle:browser-errors'])
    ->post('/errors', BrowserErrorController::class)
    ->name('errors.store');
