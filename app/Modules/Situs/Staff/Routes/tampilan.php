<?php

declare(strict_types=1);

use App\Modules\Situs\Staff\Http\Controllers\BerandaController;
use App\Modules\Situs\Staff\Http\Controllers\FooterController;
use App\Modules\Situs\Staff\Http\Controllers\HalamanController;
use Illuminate\Support\Facades\Route;

/*
 * What the public website shows on its home page, above two of its pages, in its menu and in its footer (stage R16,
 * D-264).
 */
Route::middleware(['auth:web', 'can:situs.kelola', 'lang:SitusTampilan,SitusAdmin,Pengaturan,PengaturanPendaftaran'])
    ->prefix('admin/situs')
    ->name('situs-admin.')
    ->group(static function (): void {
        Route::get('beranda', [BerandaController::class, 'show'])->name('beranda');
        Route::put('beranda', [BerandaController::class, 'update'])->name('beranda.update');
        Route::get('halaman', [HalamanController::class, 'show'])->name('halaman');
        Route::put('halaman', [HalamanController::class, 'update'])->name('halaman.update');
        Route::get('footer', [FooterController::class, 'show'])->name('footer');
        Route::put('footer', [FooterController::class, 'update'])->name('footer.update');
    });
