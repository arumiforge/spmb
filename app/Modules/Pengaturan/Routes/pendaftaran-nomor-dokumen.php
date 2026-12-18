<?php

declare(strict_types=1);

use App\Modules\Pengaturan\Http\Controllers\ContohDokumenController;
use App\Modules\Pengaturan\Http\Controllers\JenisDokumenController;
use App\Modules\Pengaturan\Http\Controllers\NomorPendaftaranController;
use Illuminate\Support\Facades\Route;

/*
 * Registration number and document types with their example files (D-224, D-226), permission
 * `pengaturan.pendaftaran`. Loaded by PengaturanServiceProvider inside the `/pengaturan` group (`auth:web`, names
 * `pengaturan.*`).
 */
Route::middleware(['can:pengaturan.pendaftaran', 'lang:Pengaturan,PengaturanNomorDokumen'])->group(static function (): void {
    Route::get('nomor-pendaftaran', [NomorPendaftaranController::class, 'show'])->name('nomor-pendaftaran');
    Route::put('nomor-pendaftaran', [NomorPendaftaranController::class, 'update'])->name('nomor-pendaftaran.update');
    Route::get('nomor-pendaftaran/contoh', [NomorPendaftaranController::class, 'preview'])->name('nomor-pendaftaran.contoh');

    Route::get('jenis-dokumen', [JenisDokumenController::class, 'index'])->name('jenis-dokumen');
    Route::post('jenis-dokumen', [JenisDokumenController::class, 'store'])->name('jenis-dokumen.store');
    Route::put('jenis-dokumen/urutan', [JenisDokumenController::class, 'reorder'])->name('jenis-dokumen.urutan');
    Route::put('jenis-dokumen/{documentType}', [JenisDokumenController::class, 'update'])
        ->whereNumber('documentType')->name('jenis-dokumen.update');
    Route::put('jenis-dokumen/{documentType}/aktif', [JenisDokumenController::class, 'active'])
        ->whereNumber('documentType')->name('jenis-dokumen.aktif');
    Route::delete('jenis-dokumen/{documentType}', [JenisDokumenController::class, 'destroy'])
        ->whereNumber('documentType')->name('jenis-dokumen.destroy');

    Route::get('jenis-dokumen/{documentType}/contoh', [ContohDokumenController::class, 'download'])
        ->whereNumber('documentType')->name('jenis-dokumen.contoh');
    Route::post('jenis-dokumen/{documentType}/contoh', [ContohDokumenController::class, 'store'])
        ->whereNumber('documentType')->name('jenis-dokumen.contoh.store');
    Route::delete('jenis-dokumen/{documentType}/contoh', [ContohDokumenController::class, 'destroy'])
        ->whereNumber('documentType')->name('jenis-dokumen.contoh.destroy');
});
