<?php

declare(strict_types=1);

use App\Modules\Pengaturan\Http\Controllers\GelombangController;
use App\Modules\Pengaturan\Http\Controllers\KelasController;
use App\Modules\Pengaturan\Http\Controllers\PernyataanKelasController;
use App\Modules\Pengaturan\Http\Controllers\TahunAjaranController;
use Illuminate\Support\Facades\Route;

/*
 * Registration setup (D-224), permission `pengaturan.pendaftaran`: academic years, classes and statements, waves.
 * Loaded by PengaturanServiceProvider inside the `/pengaturan` group (`auth:web`, names `pengaturan.*`). Rows are
 * bound on the school's own database, so an id of another school is not found.
 */
Route::middleware(['can:pengaturan.pendaftaran', 'lang:Pengaturan,PengaturanPendaftaran'])->group(static function (): void {
    Route::get('tahun-ajaran', [TahunAjaranController::class, 'index'])->name('tahun-ajaran');
    Route::post('tahun-ajaran', [TahunAjaranController::class, 'store'])->name('tahun-ajaran.store');
    Route::put('tahun-ajaran/{academicYear}', [TahunAjaranController::class, 'update'])->whereNumber('academicYear')->name('tahun-ajaran.update');
    Route::put('tahun-ajaran/{academicYear}/berjalan', [TahunAjaranController::class, 'current'])->whereNumber('academicYear')->name('tahun-ajaran.current');
    Route::put('tahun-ajaran/{academicYear}/status', [TahunAjaranController::class, 'status'])->whereNumber('academicYear')->name('tahun-ajaran.status');
    Route::delete('tahun-ajaran/{academicYear}', [TahunAjaranController::class, 'destroy'])->whereNumber('academicYear')->name('tahun-ajaran.destroy');

    Route::get('kelas', [KelasController::class, 'index'])->name('kelas');
    Route::post('kelas', [KelasController::class, 'store'])->name('kelas.store');
    Route::put('kelas/urutan', [KelasController::class, 'reorder'])->name('kelas.reorder');
    Route::put('kelas/{classType}', [KelasController::class, 'update'])->whereNumber('classType')->name('kelas.update');
    Route::put('kelas/{classType}/aktif', [KelasController::class, 'active'])->whereNumber('classType')->name('kelas.active');
    Route::delete('kelas/{classType}', [KelasController::class, 'destroy'])->whereNumber('classType')->name('kelas.destroy');

    Route::post('kelas/pernyataan', [PernyataanKelasController::class, 'store'])->name('pernyataan.store');
    Route::put('kelas/pernyataan/urutan', [PernyataanKelasController::class, 'reorder'])->name('pernyataan.reorder');
    Route::put('kelas/pernyataan/{statement}', [PernyataanKelasController::class, 'update'])->whereNumber('statement')->name('pernyataan.update');
    Route::put('kelas/pernyataan/{statement}/aktif', [PernyataanKelasController::class, 'active'])->whereNumber('statement')->name('pernyataan.active');
    Route::delete('kelas/pernyataan/{statement}', [PernyataanKelasController::class, 'destroy'])->whereNumber('statement')->name('pernyataan.destroy');

    Route::get('gelombang', [GelombangController::class, 'index'])->name('gelombang');
    Route::post('gelombang', [GelombangController::class, 'store'])->name('gelombang.store');
    Route::put('gelombang/{wave}', [GelombangController::class, 'update'])->whereNumber('wave')->name('gelombang.update');
    Route::put('gelombang/{wave}/aktif', [GelombangController::class, 'active'])->whereNumber('wave')->name('gelombang.active');
    Route::delete('gelombang/{wave}', [GelombangController::class, 'destroy'])->whereNumber('wave')->name('gelombang.destroy');
});
