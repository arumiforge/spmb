<?php

declare(strict_types=1);

use App\Modules\Tes\Http\Controllers\PengaturanController;
use App\Modules\Tes\Providers\TesServiceProvider;
use Illuminate\Support\Facades\Route;

/*
 * "Pengaturan Tes" (D-060, D-062), inside the module group (`web`, `school`, `module:tes`). Like the other settings
 * pages it lives under `/pengaturan`.
 */
Route::middleware(['auth:web', 'can:'.TesServiceProvider::MANAGE, 'lang:Pengaturan,TesPengaturan'])->group(static function (): void {
    Route::get('pengaturan/tes', [PengaturanController::class, 'show'])->name('pengaturan.tes');
    Route::put('pengaturan/tes', [PengaturanController::class, 'update'])->name('pengaturan.tes.update');
});
