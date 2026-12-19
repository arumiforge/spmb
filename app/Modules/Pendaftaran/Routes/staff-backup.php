<?php

declare(strict_types=1);

use App\Modules\Pendaftaran\Staff\Backup\BackupFormController;
use Illuminate\Support\Facades\Route;

/*
 * The backup form (formulir cadangan, R13, D-254): staff enter a registration for a family. Loaded by the module
 * provider behind the module middleware, before staff-detail.php (whose routes take numbers only).
 */
Route::middleware(['auth:web', 'lang:PendaftaranStafCadangan,Pendaftaran', 'can:pendaftar.create'])
    ->prefix('admin/pendaftar')
    ->name('pendaftar.')
    ->group(static function (): void {
        Route::get('tambah', [BackupFormController::class, 'create'])->name('tambah');
        Route::post('tambah', [BackupFormController::class, 'store'])->name('simpan');
    });
