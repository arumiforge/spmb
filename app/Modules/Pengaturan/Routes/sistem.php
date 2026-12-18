<?php

declare(strict_types=1);

use App\Modules\Pengaturan\Http\Controllers\ModulController;
use App\Modules\Pengaturan\Http\Controllers\PdfController;
use App\Modules\Pengaturan\Http\Controllers\SistemController;
use Illuminate\Support\Facades\Route;

/*
 * Technical settings, PDF engines (`sistem.pengaturan`) and module switches (`sistem.modul`), D-224. Loaded by
 * PengaturanServiceProvider inside the `/pengaturan` group (`auth:web`, names `pengaturan.*`).
 */
Route::middleware('lang:Pengaturan,PengaturanSistem')->group(static function (): void {
    Route::middleware('can:sistem.pengaturan')->group(static function (): void {
        Route::get('sistem', [SistemController::class, 'show'])->name('sistem');
        Route::put('sistem', [SistemController::class, 'update'])->name('sistem.update');

        Route::get('pdf', [PdfController::class, 'show'])->name('pdf');
        Route::put('pdf', [PdfController::class, 'update'])->name('pdf.update');
    });

    Route::middleware('can:sistem.modul')->group(static function (): void {
        Route::get('modul', [ModulController::class, 'show'])->name('modul');
        Route::put('modul/{module}', [ModulController::class, 'update'])
            ->where('module', '[a-z0-9-]+')->name('modul.update');
    });
});
