<?php

declare(strict_types=1);

use App\Modules\Pengaturan\Http\Controllers\BahasaWaktuController;
use App\Modules\Pengaturan\Http\Controllers\BrandImageController;
use App\Modules\Pengaturan\Http\Controllers\SekolahController;
use App\Modules\Pengaturan\Http\Controllers\TampilanController;
use App\Modules\Pengaturan\Http\Support\BrandImages;
use Illuminate\Support\Facades\Route;

/*
 * School identity, branding, languages and time zone (D-224), permission `pengaturan.sekolah`. Loaded by
 * PengaturanServiceProvider inside the `/pengaturan` group (`auth:web`, names `pengaturan.*`).
 */
Route::middleware(['can:pengaturan.sekolah', 'lang:Pengaturan,PengaturanSekolah'])->group(static function (): void {
    Route::get('sekolah', [SekolahController::class, 'show'])->name('sekolah');
    Route::put('sekolah', [SekolahController::class, 'update'])->name('sekolah.update');

    Route::get('tampilan', [TampilanController::class, 'show'])->name('tampilan');
    Route::put('tampilan', [TampilanController::class, 'update'])->name('tampilan.update');

    $slots = implode('|', [...array_keys(BrandImages::SLOTS), BrandImages::HERO_SLOT]);
    Route::post('tampilan/gambar/{slot}', [BrandImageController::class, 'store'])
        ->where('slot', $slots)->name('gambar.store');
    Route::delete('tampilan/gambar/foto-sampul/{file}', [BrandImageController::class, 'destroyHero'])
        ->where('file', '[A-Za-z0-9_-]+\.(?:png|jpe?g|webp)')->name('gambar.hero.destroy');
    Route::delete('tampilan/gambar/{slot}', [BrandImageController::class, 'destroy'])
        ->where('slot', implode('|', array_keys(BrandImages::SLOTS)))->name('gambar.destroy');

    Route::get('bahasa-waktu', [BahasaWaktuController::class, 'show'])->name('bahasa-waktu');
    Route::put('bahasa-waktu', [BahasaWaktuController::class, 'update'])->name('bahasa-waktu.update');
});
