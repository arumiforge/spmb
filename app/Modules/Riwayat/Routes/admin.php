<?php

declare(strict_types=1);

use App\Modules\Riwayat\Http\Controllers\RegistrationHistoryController;
use App\Modules\Riwayat\Http\Controllers\RiwayatController;
use Illuminate\Support\Facades\Route;

/*
 * Riwayat for staff with `audit.view` (R16, D-152, D-261), loaded by the module registry: every audited change of the
 * school and the registration history of all applicants. Read only, there is no other method.
 */
Route::middleware(['auth:web', 'can:audit.view', 'lang:Riwayat'])
    ->prefix('admin/riwayat')
    ->group(static function (): void {
        Route::get('/', RiwayatController::class)->name('riwayat');
        Route::get('pendaftaran', RegistrationHistoryController::class)->name('riwayat.pendaftaran');
    });
