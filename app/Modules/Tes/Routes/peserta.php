<?php

declare(strict_types=1);

use App\Modules\Tes\Http\Controllers\Peserta\PesertaController;
use Illuminate\Support\Facades\Route;

/*
 * "Peserta Tes" (R14, D-151): who sits in which test session. Loaded by TesServiceProvider inside the `web`, `school`
 * and `module:tes` group. Permission `tes.kehadiran` (Admin Sekolah, Super Admin, Panitia, Petugas Tes). The page
 * reuses the settings list components, whose text lives in PengaturanPendaftaran.
 */
Route::middleware(['auth:web', 'can:tes.kehadiran', 'lang:TesPeserta,PengaturanPendaftaran'])
    ->prefix('admin/tes')
    ->group(static function (): void {
        Route::get('peserta', PesertaController::class)->name('tes.peserta');
    });
