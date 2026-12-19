<?php

declare(strict_types=1);

use App\Http\Frontend\PublicRoute;
use App\Modules\Pendaftaran\Http\Controllers\DraftController;
use App\Modules\Pendaftaran\Http\Controllers\FormulirController;
use App\Modules\Pendaftaran\Http\Controllers\SelesaiController;
use App\Modules\Pendaftaran\Http\Controllers\SubmitController;
use Illuminate\Support\Facades\Route;

/*
 * The public registration form (no account, D-008; D-240, D-241). Loaded behind ['web', 'school'] (core module).
 * The page is a public page in three languages (PublicRoute); the drafts API is JSON for that page, its draft found
 * through the server session only. Per-IP limits; the cache store is per school, so are the counters.
 */
PublicRoute::get('daftar', FormulirController::class, 'pendaftaran.formulir', [
    'lang:Pendaftaran',
    'throttle:60,1,pendaftaran-formulir',
]);

Route::post('daftar/draf', [DraftController::class, 'store'])
    ->middleware('throttle:10,1,pendaftaran-draf-mulai')
    ->name('pendaftaran.draf.mulai');

Route::get('daftar/draf', [DraftController::class, 'show'])
    ->middleware('throttle:120,1,pendaftaran-draf')
    ->name('pendaftaran.draf.tampil');

Route::put('daftar/draf/langkah/{step}', [DraftController::class, 'update'])
    ->middleware('throttle:120,1,pendaftaran-draf-simpan')
    ->where('step', '[a-z0-9_]+')
    ->name('pendaftaran.draf.simpan');

Route::delete('daftar/draf', [DraftController::class, 'destroy'])
    ->middleware('throttle:10,1,pendaftaran-draf-hapus')
    ->name('pendaftaran.draf.hapus');

// Submit (D-146: 5 per minute per IP) and the finish page (one-time session value, D-241).
Route::post('daftar/kirim', SubmitController::class)
    ->middleware('throttle:5,1,pendaftaran-kirim')
    ->name('pendaftaran.kirim');

PublicRoute::get('daftar/selesai', SelesaiController::class, 'pendaftaran.selesai', [
    'lang:PendaftaranKirim',
    'throttle:60,1,pendaftaran-selesai',
]);

// R12 applicant side (D-245, D-246): Cek Status, the private link, the status page, corrections and uploads.
foreach (['access', 'status'] as $applicantRoutes) {
    $applicantPath = __DIR__.'/../Applicant/Routes/'.$applicantRoutes.'.php';

    if (is_file($applicantPath)) {
        require $applicantPath;
    }
}
