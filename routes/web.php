<?php

declare(strict_types=1);

use App\Central\Home\PlatformHomeController;
use App\Central\Home\PlatformLandingController;
use App\Http\Controllers\Demo\DasborController;
use App\Http\Controllers\Health\KesehatanController;
use App\Http\Controllers\Internal\SchoolProbeController;
use App\Http\Frontend\Locales;
use App\Http\Frontend\PublicRoute;
use App\Modules\Situs\Http\Controllers\BerandaController;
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
        // `/`: the Platform Admin home, or the portal's front page for everyone else (D-167); `/en` and `/ar`: the
        // front page in English and Arabic (D-109). Server-side rendered like a school's public pages; unnamed, so
        // the language links fall back to the paths `/`, `/en` and `/ar` (PublicRoute::urlIn()).
        Route::get('/', PlatformHomeController::class)->middleware(['locale:'.Locales::DEFAULT, 'ssr']);

        foreach (Locales::ALL as $locale) {
            if ($locale !== Locales::DEFAULT) {
                Route::get(PublicRoute::uri('/', $locale), PlatformLandingController::class)->middleware(['locale:'.$locale, 'ssr']);
            }
        }

        // Server health check for `spmb check` (127.0.0.1 only; 404 through Cloudflare). Without the `web` group:
        // no session, cookies or Inertia. Unnamed: one route per central host, and duplicate names break
        // `route:cache` (`php artisan optimize` in the image).
        Route::get('/kesehatan', KesehatanController::class)->withoutMiddleware('web');
    });
}

// Public pages of a school, in Indonesian, English (/en) and Arabic (/ar) (D-109).
// R10 Situs (D-235): the home page stays on when Situs is off; the other public pages are module routes.
PublicRoute::get('/', BerandaController::class, PublicRoute::HOME, ['lang:Situs,SitusBeranda']);

// INTERNAL: isolation probe and frontend demo for the test suite and local work, never registered in staging or
// production.
if (app()->environment(['local', 'testing'])) {
    Route::middleware('school')->get('/_probe', SchoolProbeController::class)->name('internal.probe');
    Route::middleware(['school', 'lang:Dasbor'])->get('/demo/dasbor', DasborController::class)->name('demo.dasbor');
}
