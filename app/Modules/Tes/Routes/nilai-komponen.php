<?php

declare(strict_types=1);

use App\Modules\Tes\Http\Controllers\Nilai\KomponenNilaiController;
use App\Modules\Tes\Providers\TesServiceProvider;
use Illuminate\Support\Facades\Route;

/*
 * "Komponen Nilai" (R15b; D-123, D-155, D-272), inside the module group (`web`, `school`, `module:tes`). Permission
 * `nilai.atur`. Like the other settings pages it lives under `/pengaturan`. The rules are in
 * App\Modules\Tes\Scores\ScoreComponents.
 */
Route::middleware(['auth:web', 'can:'.TesServiceProvider::SCORE_COMPONENTS, 'lang:PengaturanPendaftaran,NilaiKomponen'])
    ->prefix('pengaturan/nilai')
    ->whereNumber('testComponent')
    ->group(static function (): void {
        Route::get('/', [KomponenNilaiController::class, 'index'])->name('pengaturan.tes.nilai');
        Route::post('tambah', [KomponenNilaiController::class, 'store'])->name('pengaturan.tes.nilai.tambah');
        Route::post('urutkan', [KomponenNilaiController::class, 'reorder'])->name('pengaturan.tes.nilai.urutkan');
        Route::put('{testComponent}', [KomponenNilaiController::class, 'update'])->name('pengaturan.tes.nilai.ubah');
        Route::post('{testComponent}/aktif', [KomponenNilaiController::class, 'toggle'])->name('pengaturan.tes.nilai.aktif');
        Route::delete('{testComponent}', [KomponenNilaiController::class, 'destroy'])->name('pengaturan.tes.nilai.hapus');
    });
