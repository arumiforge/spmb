<?php

declare(strict_types=1);

use App\Modules\Tes\Http\Controllers\Penjadwalan\PenjadwalanController;
use App\Modules\Tes\Http\Controllers\Penjadwalan\SesiBuatBanyakController;
use Illuminate\Support\Facades\Route;

/*
 * Tes I scheduling (R14): "Buat Banyak Sesi" and automatic scheduling. Loaded by TesServiceProvider inside the
 * `web`, `school` and `module:tes` group; every route needs `tes.atur`.
 */
Route::middleware(['auth:web', 'lang:TesPenjadwalan', 'can:tes.atur'])
    ->prefix('admin/tes')
    ->group(static function (): void {
        Route::get('sesi/buat-banyak', [SesiBuatBanyakController::class, 'create'])->name('tes.sesi.buat-banyak');
        Route::post('sesi/buat-banyak/pratinjau', [SesiBuatBanyakController::class, 'preview'])->name('tes.sesi.buat-banyak.pratinjau');
        Route::post('sesi/buat-banyak', [SesiBuatBanyakController::class, 'store'])->name('tes.sesi.buat-banyak.store');

        Route::get('penjadwalan', [PenjadwalanController::class, 'index'])->name('tes.penjadwalan');
        Route::post('penjadwalan', [PenjadwalanController::class, 'run'])->name('tes.penjadwalan.run');
    });
