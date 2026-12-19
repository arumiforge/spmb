<?php

declare(strict_types=1);

use App\Modules\Panduan\Http\Controllers\PanduanController;
use Illuminate\Support\Facades\Route;

/*
 * Staff guides (D-097, D-263), inside the module group (`web`, `school`, `module:panduan`). No permission: every
 * signed-in staff member reads the guides of their own roles; the controller answers 404 for another role's guide.
 */
Route::middleware(['auth:web', 'lang:Panduan'])->prefix('admin/panduan')->group(static function (): void {
    Route::get('/', [PanduanController::class, 'index'])->name('panduan');
    Route::get('{peran}', [PanduanController::class, 'show'])->where('peran', '[a-z-]+')->name('panduan.peran');
});
