<?php

declare(strict_types=1);

use App\Http\Frontend\PublicRoute;
use App\Modules\Pendaftaran\Access\AccessLink;
use App\Modules\Pendaftaran\Applicant\Access\ApplicantLimits;
use App\Modules\Pendaftaran\Applicant\Http\Controllers\CekStatusController;
use App\Modules\Pendaftaran\Applicant\Http\Middleware\EnsureApplicantSession;
use Illuminate\Support\Facades\Route;

/*
 * The applicant's way in (D-008, D-245): Cek Status, the private link, "Keluar" and a new private link. Required by
 * the module's Routes/public.php inside ['web', 'school']. Names start with `cek-status` (the subscription gate's
 * read-only mode allows those); the private link keeps R11's name AccessLink::ROUTE. Limits per IP and school are
 * the named rate limiters of ApplicantLimits.
 */
PublicRoute::get('cek-status', [CekStatusController::class, 'show'], AccessLink::STATUS_ROUTE, [
    'lang:PendaftaranStatus',
    'throttle:60,1,cek-status-halaman',
]);

Route::post('cek-status/masuk', [CekStatusController::class, 'signIn'])
    ->middleware('throttle:'.ApplicantLimits::SIGN_IN)
    ->name('cek-status.masuk');

foreach (PublicRoute::get(AccessLink::PATH.'/{token}', [CekStatusController::class, 'link'], AccessLink::ROUTE, [
    'throttle:'.ApplicantLimits::LINK,
]) as $route) {
    $route->where('token', '[^/]{1,200}');
}

Route::post('cek-status/keluar', [CekStatusController::class, 'signOut'])
    ->middleware('throttle:30,1,cek-status-keluar')
    ->name('cek-status.keluar');

Route::post('cek-status/tautan-baru', [CekStatusController::class, 'newLink'])
    ->middleware(['throttle:'.ApplicantLimits::NEW_LINK, EnsureApplicantSession::class])
    ->name('cek-status.tautan-baru');
