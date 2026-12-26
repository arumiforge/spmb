<?php

declare(strict_types=1);

use App\Modules\Asisten\Staff\Http\Controllers\AsistenController;
use App\Modules\Asisten\Staff\Http\Controllers\ChoiceController;
use App\Modules\Asisten\Staff\Http\Controllers\PictureController;
use App\Modules\Asisten\Staff\Http\Controllers\QuestionLogController;
use Illuminate\Support\Facades\Route;

/*
 * Tanya Asisten for staff (R18, D-110, D-282), loaded behind ['web', 'school', 'module:asisten'] by the module
 * registry: the widget's settings with its quick choices, and the log of visitor questions.
 */
Route::middleware(['auth:web', 'can:asisten.atur', 'lang:AsistenAdmin,Pengaturan,PengaturanPendaftaran'])
    ->prefix('admin/asisten')
    ->group(static function (): void {
        Route::get('/', [AsistenController::class, 'index'])->name('asisten');
        Route::get('pertanyaan', QuestionLogController::class)->name('asisten.pertanyaan');

        Route::middleware('throttle:60,1')->group(static function (): void {
            Route::put('pengaturan', [AsistenController::class, 'update'])->name('asisten.pengaturan');
            Route::post('gambar', [PictureController::class, 'store'])->name('asisten.gambar');
            Route::delete('gambar', [PictureController::class, 'destroy'])->name('asisten.gambar.hapus');

            Route::post('pilihan', [ChoiceController::class, 'store'])->name('asisten.pilihan.tambah');
            Route::put('pilihan/urutan', [ChoiceController::class, 'reorder'])->name('asisten.pilihan.urutan');
            Route::delete('pilihan', [ChoiceController::class, 'reset'])->name('asisten.pilihan.bawaan');
            Route::put('pilihan/{choice}', [ChoiceController::class, 'update'])->name('asisten.pilihan.ubah');
            Route::delete('pilihan/{choice}', [ChoiceController::class, 'destroy'])->name('asisten.pilihan.hapus');
        });
    });
