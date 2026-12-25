<?php

declare(strict_types=1);

use App\Modules\Statistik\Enums\Breakdown;
use App\Modules\Statistik\Http\Controllers\StatistikController;
use App\Modules\Statistik\Http\Controllers\StatistikDownloadController;
use Illuminate\Support\Facades\Route;

/*
 * Statistik pendaftar for staff (R16, D-111, D-152, D-262), loaded behind ['web', 'school', 'module:statistik'] by
 * the module registry: the page (`laporan.view`) and one CSV per breakdown (`laporan.export`, throttled like the
 * Data Pendaftar export).
 */
Route::middleware(['auth:web', 'lang:Statistik'])
    ->prefix('admin/statistik')
    ->group(static function (): void {
        Route::get('/', StatistikController::class)
            ->middleware('can:laporan.view')
            ->name('statistik');

        Route::get('unduh/{bagian}', StatistikDownloadController::class)
            ->middleware(['can:laporan.export', 'throttle:10,1,statistik-unduh'])
            ->whereIn('bagian', Breakdown::values())
            ->name('statistik.unduh');
    });
