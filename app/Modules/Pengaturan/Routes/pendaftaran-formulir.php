<?php

declare(strict_types=1);

use App\Modules\Pengaturan\Http\Controllers\AlurController;
use App\Modules\Pengaturan\Http\Controllers\FormulirController;
use Illuminate\Support\Facades\Route;

/*
 * Form builder and flows (D-228), inside the `pengaturan.` group of PengaturanServiceProvider (prefix `/pengaturan`,
 * `auth:web`). Permission `pengaturan.pendaftaran`.
 */
Route::middleware(['can:pengaturan.pendaftaran', 'lang:Pengaturan,PengaturanFormulir'])->group(static function (): void {
    Route::get('formulir', [FormulirController::class, 'show'])->name('formulir');
    Route::put('formulir/draf', [FormulirController::class, 'saveDraft'])->name('formulir.draft');
    Route::delete('formulir/draf', [FormulirController::class, 'discard'])->name('formulir.discard');
    Route::post('formulir/terbitkan', [FormulirController::class, 'publish'])->name('formulir.publish');

    Route::get('alur', [AlurController::class, 'show'])->name('alur');
    Route::put('alur', [AlurController::class, 'update'])->name('alur.update');
});
