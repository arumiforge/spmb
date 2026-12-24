<?php

declare(strict_types=1);

use App\Modules\Tes\Http\Controllers\Riwayat\RiwayatJadwalController;
use Illuminate\Support\Facades\Route;

/*
 * The log of test schedule changes (R14; D-059), inside the module group (`web`, `school`, `module:tes`). Read-only,
 * for staff with `tes.kehadiran` (Admin Sekolah, Panitia).
 */
Route::middleware(['auth:web', 'can:tes.kehadiran', 'lang:TesRiwayat'])
    ->prefix('admin/tes')
    ->name('tes.')
    ->group(static function (): void {
        Route::get('riwayat-jadwal', RiwayatJadwalController::class)->name('riwayat-jadwal');
    });
