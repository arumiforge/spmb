<?php

declare(strict_types=1);

use App\Modules\Tes\Http\Controllers\Kehadiran\KehadiranController;
use App\Modules\Tes\Http\Controllers\Kehadiran\KehadiranSesiController;
use App\Modules\Tes\Providers\TesServiceProvider;
use Illuminate\Support\Facades\Route;

/*
 * Attendance on the test day (R15a; D-061, D-151, D-268), inside the module group (`web`, `school`, `module:tes`).
 * Permission `tes.kehadiran`; what only `tes.atur` may do is decided in App\Modules\Tes\Seats\StaffSeatChanges. Searches
 * and scans are POST, so names and card codes never sit in a URL. Soft-deleted sessions and registrations do not bind.
 */
Route::middleware(['auth:web', 'can:'.TesServiceProvider::ATTEND, 'lang:TesKehadiran,Status'])
    ->prefix('admin/tes/kehadiran')
    ->whereNumber(['testSession', 'registration'])
    ->group(static function (): void {
        Route::get('/', [KehadiranController::class, 'index'])->name('tes.kehadiran');
        Route::post('cari', [KehadiranController::class, 'find'])->name('tes.kehadiran.cari');
        Route::get('sesi/{testSession}', [KehadiranSesiController::class, 'show'])->name('tes.kehadiran.sesi');
        Route::post('sesi/{testSession}/pindai', [KehadiranSesiController::class, 'scan'])->name('tes.kehadiran.pindai');
        Route::get('sesi/{testSession}/foto/{registration}', [KehadiranSesiController::class, 'photo'])->name('tes.kehadiran.foto');
        Route::post('sesi/{testSession}/catat', [KehadiranSesiController::class, 'record'])->name('tes.kehadiran.catat');
        Route::post('sesi/{testSession}/sisa', [KehadiranSesiController::class, 'remaining'])->name('tes.kehadiran.sisa');
        Route::post('sesi/{testSession}/pindah', [KehadiranSesiController::class, 'move'])->name('tes.kehadiran.pindah');
    });
