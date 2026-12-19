<?php

declare(strict_types=1);

use App\Modules\Pendaftaran\Staff\Export\RegistrationExportController;
use App\Modules\Pendaftaran\Staff\Listing\RegistrationListController;
use Illuminate\Support\Facades\Route;

/*
 * Data Pendaftar for staff (R13, D-250, D-252), loaded behind ['web', 'school', 'module:pendaftaran'] by the module
 * registry: the list and its export (XLSX or CSV, same filters). The detail and change pages live in
 * Routes/staff-*.php. Indonesian slugs, as on the old `react` branch.
 */
Route::middleware(['auth:web', 'lang:PendaftaranStafDaftar'])
    ->prefix('admin/pendaftar')
    ->group(static function (): void {
        Route::get('/', RegistrationListController::class)
            ->middleware('can:pendaftar.view')
            ->name('pendaftar');

        Route::get('ekspor', RegistrationExportController::class)
            ->middleware(['can:pendaftar.export', 'throttle:10,1,pendaftar-ekspor'])
            ->name('pendaftar.ekspor');
    });
