<?php

declare(strict_types=1);

use App\Central\Server\Http\ServerStatusController;
use App\Tenancy\DomainSchoolFinder;
use Illuminate\Support\Facades\Route;

/*
 * "Kondisi server" (D-203): read-only server state for Platform Admins, on the central hosts only. Loaded by
 * App\Central\Server\ServerServiceProvider. The name is given on the first central host only, so it stays unique
 * for `route:cache`. Every route has an entry in tests/Isolation/RouteCoverage.php.
 */
foreach (array_values(resolve(DomainSchoolFinder::class)->centralHosts()) as $index => $centralHost) {
    $route = Route::domain($centralHost)
        ->middleware(['web', 'central', 'auth:platform', 'lang:PlatformServer'])
        ->get('kondisi-server', ServerStatusController::class);

    if ($index === 0) {
        $route->name('platform.server');
    }
}
