<?php

declare(strict_types=1);

use App\Modules\Tes\Http\Controllers\JadwalPendaftar\JadwalPendaftarController;
use App\Modules\Tes\Providers\TesServiceProvider;
use Illuminate\Support\Facades\Route;

/*
 * One applicant's test seat (R14; D-059, D-060, D-061, D-064, D-151), inside the module group (`web`, `school`,
 * `module:tes`). Permission `tes.kehadiran`; what only `tes.atur` may do (a full session, an earlier or past date) is
 * decided in App\Modules\Tes\Seats\StaffSeatChanges. A soft-deleted registration does not bind (404).
 */
Route::middleware(['auth:web', 'can:'.TesServiceProvider::ATTEND, 'lang:TesJadwalPendaftar'])
    ->prefix('admin/pendaftar/{registration}/tes')
    ->whereNumber('registration')
    ->group(static function (): void {
        Route::get('/', [JadwalPendaftarController::class, 'show'])->name('tes.jadwal-pendaftar');
        Route::post('beri', [JadwalPendaftarController::class, 'assign'])->name('tes.jadwal-pendaftar.beri');
        Route::post('pindah', [JadwalPendaftarController::class, 'move'])->name('tes.jadwal-pendaftar.pindah');
        Route::post('keluarkan', [JadwalPendaftarController::class, 'remove'])->name('tes.jadwal-pendaftar.keluarkan');
    });
