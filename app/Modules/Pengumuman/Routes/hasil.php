<?php

declare(strict_types=1);

use App\Modules\Pengumuman\Http\Controllers\Hasil\HasilSeleksiController;
use App\Modules\Pengumuman\Http\Controllers\Hasil\PengaturanHasilController;
use App\Modules\Pengumuman\Providers\PengumumanServiceProvider;
use Illuminate\Support\Facades\Route;

/*
 * "Hasil Seleksi" and its settings (R17; D-156, D-274), inside the module group (`web`, `school`,
 * `module:pengumuman`). Reading the list needs `pengumuman.kelola`; every change and the settings
 * `pengumuman.setujui`.
 */
Route::middleware(['auth:web', 'can:'.PengumumanServiceProvider::MANAGE, 'lang:HasilSeleksi,Status'])
    ->prefix('admin/hasil-seleksi')
    ->group(static function (): void {
        Route::get('/', [HasilSeleksiController::class, 'index'])->name('hasil-seleksi');

        Route::middleware('can:'.PengumumanServiceProvider::APPROVE)->group(static function (): void {
            Route::post('tetapkan', [HasilSeleksiController::class, 'decide'])->name('hasil-seleksi.tetapkan');
            Route::post('setujui', [HasilSeleksiController::class, 'approve'])->name('hasil-seleksi.setujui');
            Route::post('buka', [HasilSeleksiController::class, 'reopen'])->name('hasil-seleksi.buka');
            Route::post('lampirkan', [HasilSeleksiController::class, 'attach'])->name('hasil-seleksi.lampirkan');
        });
    });

Route::middleware(['auth:web', 'can:'.PengumumanServiceProvider::APPROVE, 'lang:HasilSeleksi,Status'])
    ->prefix('pengaturan/hasil-seleksi')
    ->whereNumber('resultOutcome')
    ->group(static function (): void {
        Route::get('/', [PengaturanHasilController::class, 'index'])->name('pengaturan.hasil-seleksi');
        Route::post('tambah', [PengaturanHasilController::class, 'store'])->name('pengaturan.hasil-seleksi.tambah');
        Route::post('urutkan', [PengaturanHasilController::class, 'reorder'])->name('pengaturan.hasil-seleksi.urutkan');
        Route::post('catatan', [PengaturanHasilController::class, 'note'])->name('pengaturan.hasil-seleksi.catatan');
        Route::put('{resultOutcome}', [PengaturanHasilController::class, 'update'])->name('pengaturan.hasil-seleksi.ubah');
        Route::post('{resultOutcome}/aktif', [PengaturanHasilController::class, 'toggle'])->name('pengaturan.hasil-seleksi.aktif');
        Route::delete('{resultOutcome}', [PengaturanHasilController::class, 'destroy'])->name('pengaturan.hasil-seleksi.hapus');
    });
