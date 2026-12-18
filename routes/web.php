<?php

declare(strict_types=1);

use App\Auth\Http\Controllers\PlatformHomeController;
use App\Http\Controllers\Demo\BerandaController;
use App\Http\Controllers\Demo\DasborController;
use App\Http\Controllers\Health\KesehatanController;
use App\Http\Controllers\Internal\SchoolProbeController;
use App\Http\Frontend\PublicRoute;
use App\Tenancy\DomainSchoolFinder;
use Illuminate\Support\Facades\Route;

/*
 * Every route here is either a central route (allow-list in tests/Isolation/RouteCoverage.php) or has an
 * isolation case listed there; tests/Isolation/RouteCoverageTest.php fails for an unlisted route.
 * `/up` (health) is registered in bootstrap/app.php.
 *
 * Wayfinder (`php artisan wayfinder:generate`, also run by the Vite plugin) writes typed route helpers for these
 * routes to resources/js/actions and resources/js/routes; both are generated and not committed.
 */

// Central (platform) routes: bound to each central host, so a school's page with the same path (`/`) does not
// clash with them. Registered first: a central host matches here before the school routes below. The sign-in
// routes of both hosts are in app/Auth/routes.php.
foreach (resolve(DomainSchoolFinder::class)->centralHosts() as $centralHost) {
    Route::domain($centralHost)->middleware('central')->group(function (): void {
        Route::get('/', PlatformHomeController::class)->middleware('lang:Akun');

        // Server health check for `spmb check` (127.0.0.1 only; 404 through Cloudflare). Without the `web` group:
        // no session, cookies or Inertia. Unnamed: one route per central host, and duplicate names break
        // `route:cache` (`php artisan optimize` in the image).
        Route::get('/kesehatan', KesehatanController::class)->withoutMiddleware('web');
    });
}

// Public pages of a school, in Indonesian, English (/en) and Arabic (/ar) (D-109).
// R10: the real home page (Situs, rewrite plan §13) replaces the demo controller.
PublicRoute::get('/', BerandaController::class, PublicRoute::HOME);

// INTERNAL: isolation probe and frontend demo for the test suite and local work, never registered in staging or
// production.
if (app()->environment(['local', 'testing'])) {
    Route::middleware('school')->get('/_probe', SchoolProbeController::class)->name('internal.probe');
    Route::middleware(['school', 'lang:Dasbor'])->get('/demo/dasbor', DasborController::class)->name('demo.dasbor');
}
