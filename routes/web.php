<?php

declare(strict_types=1);

use App\Http\Controllers\Internal\SchoolProbeController;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;

/*
 * Every route here is either a central route (allow-list in tests/Isolation/RouteCoverage.php) or has an
 * isolation case listed there; tests/Isolation/RouteCoverageTest.php fails for an unlisted route.
 * `/up` (health) is registered in bootstrap/app.php.
 */

// Central (platform) routes: only on central hosts.
Route::middleware('central')->group(function (): void {
    Route::get('/', fn (): Factory|View => view('welcome'));
});

// INTERNAL: isolation probe for the test suite, never registered in staging or production.
if (app()->environment(['local', 'testing'])) {
    Route::middleware('school')->get('/_probe', SchoolProbeController::class)->name('internal.probe');
}
