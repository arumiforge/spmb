<?php

declare(strict_types=1);

use App\Modules\Tes\Http\Controllers\Nilai\IsiNilaiController;
use App\Modules\Tes\Http\Controllers\Nilai\IsiNilaiSesiController;
use App\Modules\Tes\Providers\TesServiceProvider;
use Illuminate\Support\Facades\Route;

/*
 * Entering test values (R15b; D-123, D-155), inside the module group (`web`, `school`, `module:tes`). Permission
 * `nilai.input`. The rules are in App\Modules\Tes\Scores\ScoreEntry. Soft-deleted sessions do not bind.
 */
Route::middleware(['auth:web', 'can:'.TesServiceProvider::SCORE_ENTRY, 'lang:NilaiIsi,Status'])
    ->prefix('admin/tes/nilai')
    ->whereNumber(['testSession', 'testResult'])
    ->group(static function (): void {
        Route::get('/', IsiNilaiController::class)->name('tes.nilai');
        Route::get('sesi/{testSession}', [IsiNilaiSesiController::class, 'show'])->name('tes.nilai.sesi');
        Route::post('sesi/{testSession}/simpan', [IsiNilaiSesiController::class, 'save'])->name('tes.nilai.simpan');
        Route::get('riwayat/{testResult}', [IsiNilaiSesiController::class, 'history'])->name('tes.nilai.riwayat');
    });
