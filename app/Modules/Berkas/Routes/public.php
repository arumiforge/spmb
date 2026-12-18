<?php

declare(strict_types=1);

use App\Modules\Berkas\Http\Controllers\DraftUploadController;
use App\Modules\Berkas\Http\Controllers\ExampleFileController;
use Illuminate\Support\Facades\Route;

/*
 * Public routes of Berkas (no account, D-008), loaded behind ['web', 'school'] by the module registry (core module,
 * always on). Uploads work only on the draft of the applicant's session; files are never public URLs: a preview
 * needs a signed link (5 minutes) and the session's draft, an example file an active type that shows it. Each route
 * has its own per-IP limit (the throttle prefix keeps the counters apart; counters are per school).
 */
Route::post('/daftar/berkas/{documentType}', [DraftUploadController::class, 'store'])
    ->whereNumber('documentType')
    ->middleware('throttle:'.DraftUploadController::UPLOADS_PER_MINUTE.',1,berkas-unggah')
    ->name('berkas.unggah');

Route::delete('/daftar/berkas/{uploadDraft}', [DraftUploadController::class, 'destroy'])
    ->whereNumber('uploadDraft')
    ->middleware('throttle:'.DraftUploadController::CHANGES_PER_MINUTE.',1,berkas-hapus')
    ->name('berkas.hapus');

Route::get('/daftar/berkas/{uploadDraft}/lihat', [DraftUploadController::class, 'show'])
    ->whereNumber('uploadDraft')
    ->middleware(['signed:relative', 'throttle:'.DraftUploadController::VIEWS_PER_MINUTE.',1,berkas-lihat'])
    ->name('berkas.lihat');

Route::get('/contoh-berkas/{documentType}', ExampleFileController::class)
    ->whereNumber('documentType')
    ->middleware('throttle:'.ExampleFileController::PER_MINUTE.',1,berkas-contoh')
    ->name('berkas.contoh');
