<?php

declare(strict_types=1);

use App\Central\Support\Http\HandoverController;
use App\Central\Support\Http\PlatformSupportAccessController;
use App\Central\Support\Http\SchoolSupportAccessController;
use App\Tenancy\DomainSchoolFinder;
use Illuminate\Support\Facades\Route;

/*
 * Support access (D-209), loaded by App\Central\Support\SupportServiceProvider. Every route has an entry in
 * tests/Isolation/RouteCoverage.php.
 */

// Platform panel: the schools that switched support access on, and the hand-over into one (central hosts only).
// Named for the first central host only, like the Referensi platform pages: `route:cache` rejects a name used twice;
// route() then points at the first central host.
foreach (array_values(resolve(DomainSchoolFinder::class)->centralHosts()) as $index => $centralHost) {
    Route::domain($centralHost)
        ->middleware(['web', 'central', 'auth:platform', 'lang:Dukungan'])
        ->group(function () use ($index): void {
            $list = Route::get('/akses-dukungan', [PlatformSupportAccessController::class, 'index']);
            $enter = Route::post('/akses-dukungan/{grant}/masuk', [PlatformSupportAccessController::class, 'enter'])
                ->whereNumber('grant')
                ->middleware('throttle:20,1');

            if ($index === 0) {
                $list->name('platform.dukungan');
                $enter->name('platform.dukungan.masuk');
            }
        });
}

// School: the Super Admin's page to switch support access on or off and end support sessions.
Route::middleware(['web', 'school', 'auth:web', 'can:sistem.keamanan', 'lang:Dukungan'])
    ->prefix('/pengguna/keamanan/akses-dukungan')
    ->group(function (): void {
        Route::get('/', [SchoolSupportAccessController::class, 'show'])->name('dukungan.akses');
        Route::post('/', [SchoolSupportAccessController::class, 'store'])->name('dukungan.akses.mulai');
        Route::delete('/', [SchoolSupportAccessController::class, 'destroy'])->name('dukungan.akses.akhiri');
        Route::delete('/sesi/{session}', [SchoolSupportAccessController::class, 'endSession'])
            ->whereUuid('session')
            ->name('dukungan.akses.sesi.akhiri');
    });

// School: the hand-over link the platform redirects to (temporary signed URL with a one-time token).
Route::middleware(['web', 'school', 'signed', 'throttle:20,1'])
    ->get('/dukungan/masuk/{token}', HandoverController::class)
    ->where('token', '[A-Za-z0-9]{64}')
    ->name('dukungan.masuk');
