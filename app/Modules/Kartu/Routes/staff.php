<?php

declare(strict_types=1);

use App\Modules\Kartu\Http\Controllers\CetakController;
use App\Modules\Kartu\Http\Controllers\PengaturanController;
use Illuminate\Support\Facades\Route;

/*
 * Staff card routes (D-247), inside the module group (`web`, `school`, `module:kartu`). Print and renew sit next to
 * the registration (`/pendaftar/{id}/kartu`); the R13 registration page links to them. The settings page lives with
 * the other settings pages under `/pengaturan`.
 */
Route::middleware(['auth:web', 'lang:Kartu'])->group(static function (): void {
    Route::middleware('can:kartu.cetak')->group(static function (): void {
        Route::get('pendaftar/{registration}/kartu', [CetakController::class, 'show'])->name('kartu.cetak');
        Route::post('pendaftar/{registration}/kartu/baru', [CetakController::class, 'renew'])->name('kartu.baru');
    });

    Route::middleware(['can:pengaturan.pendaftaran', 'lang:Pengaturan'])->group(static function (): void {
        Route::get('pengaturan/kartu', [PengaturanController::class, 'show'])->name('pengaturan.kartu');
        Route::put('pengaturan/kartu', [PengaturanController::class, 'update'])->name('pengaturan.kartu.update');
    });
});
