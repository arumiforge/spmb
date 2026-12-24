<?php

declare(strict_types=1);

use App\Modules\Analitik\Staff\Http\Controllers\PengunjungController;
use App\Modules\Analitik\Staff\Http\Controllers\PengunjungSettingsController;
use Illuminate\Support\Facades\Route;

/*
 * Pengunjung situs for staff (R16, D-106, D-236, D-265), loaded behind ['web', 'school', 'module:analitik'] by the
 * module registry: the page (`analitik.view`) and the footer counter switch, which changes the public website and so
 * also needs `situs.kelola` (the leadership only reads the numbers).
 */
Route::middleware(['auth:web', 'can:analitik.view', 'lang:AnalitikAdmin,Pengaturan'])
    ->prefix('admin/pengunjung')
    ->group(static function (): void {
        Route::get('/', PengunjungController::class)->name('pengunjung');

        Route::put('pengaturan', PengunjungSettingsController::class)
            ->middleware('can:situs.kelola')
            ->name('pengunjung.pengaturan');
    });
