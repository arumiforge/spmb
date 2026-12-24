<?php

declare(strict_types=1);

use App\Modules\Situs\Staff\Http\Controllers\BeritaSingkatController;
use App\Modules\Situs\Staff\Http\Controllers\PopupController;
use App\Modules\Situs\Staff\Http\Controllers\TanyaJawabController;
use Illuminate\Support\Facades\Route;

/*
 * Staff pages of the public website: questions and answers, news ticker and popup (R16, D-264). Loaded by
 * SitusServiceProvider behind `web`, `school` and the module gate.
 */
Route::middleware(['auth:web', 'can:situs.kelola', 'lang:SitusAdmin,Pengaturan,PengaturanPendaftaran'])
    ->prefix('admin/situs')
    ->name('situs-admin.')
    ->group(static function (): void {
        Route::prefix('tanya-jawab')->controller(TanyaJawabController::class)->group(static function (): void {
            Route::get('/', 'index')->name('tanya-jawab');
            Route::get('tambah', 'create')->name('tanya-jawab.tambah');
            Route::post('/', 'store')->name('tanya-jawab.store');
            Route::put('pengaturan', 'settings')->name('tanya-jawab.settings');
            Route::put('urutan', 'reorder')->name('tanya-jawab.reorder');
            Route::put('topik', 'topic')->name('tanya-jawab.topic');
            Route::put('{item}', 'update')->whereNumber('item')->name('tanya-jawab.update');
            Route::put('{item}/tampil', 'published')->whereNumber('item')->name('tanya-jawab.published');
            Route::delete('{item}', 'destroy')->whereNumber('item')->name('tanya-jawab.destroy');
        });

        Route::prefix('berita-singkat')->controller(BeritaSingkatController::class)->group(static function (): void {
            Route::get('/', 'index')->name('berita-singkat');
            Route::post('/', 'store')->name('berita-singkat.store');
            Route::put('pengaturan', 'settings')->name('berita-singkat.settings');
            Route::put('urutan', 'reorder')->name('berita-singkat.reorder');
            Route::put('{item}', 'update')->whereNumber('item')->name('berita-singkat.update');
            Route::put('{item}/aktif', 'active')->whereNumber('item')->name('berita-singkat.active');
            Route::delete('{item}', 'destroy')->whereNumber('item')->name('berita-singkat.destroy');
        });

        Route::prefix('popup')->controller(PopupController::class)->group(static function (): void {
            Route::get('/', 'show')->name('popup');
            Route::put('/', 'update')->name('popup.update');
            Route::post('gambar', 'storeImage')->name('popup.image.store');
            Route::delete('gambar', 'destroyImage')->name('popup.image.destroy');
        });
    });
