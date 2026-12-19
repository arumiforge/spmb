<?php

declare(strict_types=1);

use App\Modules\Tes\Http\Controllers\Jadwal\KalenderController;
use App\Modules\Tes\Http\Controllers\Jadwal\RuangController;
use App\Modules\Tes\Http\Controllers\Jadwal\SesiController;
use Illuminate\Support\Facades\Route;

/*
 * Test scheduling pages (R14; D-059, D-061, D-064, D-151), inside the module group (`web`, `school`, `module:tes`):
 * rooms, the test calendar with holidays, and single sessions. Permission `tes.atur` (Admin Sekolah, Super Admin).
 * The pages reuse the settings list components, whose text lives in PengaturanPendaftaran.
 */
Route::middleware(['auth:web', 'can:tes.atur', 'lang:TesJadwal,PengaturanPendaftaran'])
    ->prefix('admin/tes')
    ->name('tes.')
    ->group(static function (): void {
        Route::get('ruang', [RuangController::class, 'index'])->name('ruang');
        Route::post('ruang', [RuangController::class, 'store'])->name('ruang.store');
        Route::put('ruang/{testRoom}', [RuangController::class, 'update'])->whereNumber('testRoom')->name('ruang.update');
        Route::put('ruang/{testRoom}/status', [RuangController::class, 'status'])->whereNumber('testRoom')->name('ruang.status');
        Route::delete('ruang/{testRoom}', [RuangController::class, 'destroy'])->whereNumber('testRoom')->name('ruang.destroy');

        Route::get('kalender', [KalenderController::class, 'index'])->name('kalender');
        Route::post('kalender/libur', [KalenderController::class, 'store'])->name('kalender.store');
        Route::delete('kalender/libur/{testHoliday}', [KalenderController::class, 'destroy'])->whereNumber('testHoliday')->name('kalender.destroy');

        Route::get('sesi', [SesiController::class, 'index'])->name('sesi');
        Route::post('sesi', [SesiController::class, 'store'])->name('sesi.store');
        Route::put('sesi/{testSession}', [SesiController::class, 'update'])->whereNumber('testSession')->name('sesi.update');
        Route::put('sesi/{testSession}/status', [SesiController::class, 'status'])->whereNumber('testSession')->name('sesi.status');
        Route::delete('sesi/{testSession}', [SesiController::class, 'destroy'])->whereNumber('testSession')->name('sesi.destroy');
    });
