<?php

declare(strict_types=1);

use App\Modules\Tes\Http\Controllers\Nilai\PersetujuanNilaiController;
use App\Modules\Tes\Http\Controllers\Nilai\PersetujuanNilaiSesiController;
use App\Modules\Tes\Providers\TesServiceProvider;
use Illuminate\Support\Facades\Route;

/*
 * Approving test values, announcing them, opening them again and the committee's note (R15b; D-123, D-155, D-271), inside the module
 * group (`web`, `school`, `module:tes`). Permission `nilai.setujui`. The rules are in App\Modules\Tes\Scores\ScoreApproval.
 */
Route::middleware(['auth:web', 'can:'.TesServiceProvider::SCORE_APPROVAL, 'lang:NilaiPersetujuan,Status'])
    ->prefix('admin/tes/nilai/persetujuan')
    ->whereNumber('testSession')
    ->group(static function (): void {
        Route::get('/', PersetujuanNilaiController::class)->name('tes.nilai.persetujuan');
        Route::get('sesi/{testSession}', [PersetujuanNilaiSesiController::class, 'show'])->name('tes.nilai.persetujuan.sesi');
        Route::post('sesi/{testSession}/setujui', [PersetujuanNilaiSesiController::class, 'approve'])->name('tes.nilai.persetujuan.setujui');
        Route::post('sesi/{testSession}/umumkan', [PersetujuanNilaiSesiController::class, 'publish'])->name('tes.nilai.persetujuan.umumkan');
        Route::post('sesi/{testSession}/buka', [PersetujuanNilaiSesiController::class, 'reopen'])->name('tes.nilai.persetujuan.buka');
        Route::post('sesi/{testSession}/catatan', [PersetujuanNilaiSesiController::class, 'recommend'])->name('tes.nilai.persetujuan.catatan');
    });
