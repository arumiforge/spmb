<?php

declare(strict_types=1);

use App\Central\Billing\School\Http\Documents\LanggananPdfController;
use Illuminate\Support\Facades\Route;

/*
 * The school's own invoice and receipt PDFs (`sistem.langganan`, Super Admin, D-233). Loaded by LanggananModule
 * inside the module group (`web`, `school`); names `langganan.dokumen.*`, which the subscription gate lets through
 * for a read-only or suspended school (D-232).
 */
Route::middleware(['auth:web', 'can:sistem.langganan'])
    ->prefix('langganan')
    ->name('langganan.dokumen.')
    ->group(static function (): void {
        Route::get('tagihan/{invoice}/pdf', [LanggananPdfController::class, 'invoice'])->whereNumber('invoice')->name('tagihan');
        Route::get('kuitansi/{payment}/pdf', [LanggananPdfController::class, 'receipt'])->whereNumber('payment')->name('kuitansi');
    });
