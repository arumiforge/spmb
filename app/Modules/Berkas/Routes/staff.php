<?php

declare(strict_types=1);

use App\Modules\Berkas\Staff\Http\Controllers\AntreanBerkasController;
use Illuminate\Support\Facades\Route;

/*
 * Berkas for staff (D-253), loaded by BerkasServiceProvider behind ['web', 'school']: the queue, checks, paper
 * receipts, replacements and the receipt PDF need `pendaftar.verifikasi`. A file is streamed only through a signed
 * link of a few minutes (RegistrationDocumentsData::previewUrl) to staff with `pendaftar.verifikasi` or
 * `pendaftar.view` (checked in the controller); files stay on the school's private disk.
 */
Route::middleware(['auth:web', 'lang:BerkasStaf'])->prefix('admin/berkas')->group(static function (): void {
    Route::get('versi/{version}', [AntreanBerkasController::class, 'file'])
        ->whereNumber('version')
        ->middleware(['signed:relative', 'throttle:120,1,berkas-staf-lihat'])
        ->name('antrean-berkas.lihat');

    Route::middleware('can:pendaftar.verifikasi')->group(static function (): void {
        Route::get('/', [AntreanBerkasController::class, 'index'])->name('antrean-berkas');

        Route::get('{registration}/tanda-terima', [AntreanBerkasController::class, 'receipt'])
            ->whereNumber('registration')
            ->name('antrean-berkas.tanda-terima');

        Route::post('{registration}/jenis/{documentType}/periksa', [AntreanBerkasController::class, 'verify'])
            ->whereNumber(['registration', 'documentType'])
            ->name('antrean-berkas.periksa');

        Route::post('{registration}/jenis/{documentType}/terima', [AntreanBerkasController::class, 'receive'])
            ->whereNumber(['registration', 'documentType'])
            ->name('antrean-berkas.terima');

        Route::post('{registration}/jenis/{documentType}/ganti', [AntreanBerkasController::class, 'replace'])
            ->whereNumber(['registration', 'documentType'])
            ->middleware('throttle:30,1,berkas-staf-ganti')
            ->name('antrean-berkas.ganti');
    });
});
