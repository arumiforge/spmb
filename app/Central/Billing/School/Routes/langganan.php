<?php

declare(strict_types=1);

use App\Central\Billing\School\Http\LanggananController;
use Illuminate\Support\Facades\Route;

/*
 * The school's "Langganan" page (`sistem.langganan`, Super Admin, D-233): plan, last day, invoices, payments and the
 * proof upload. Loaded by LanggananModule inside the module group (`web`, `school`); every name starts with
 * `langganan`, which the subscription gate lets through for a read-only or suspended school (D-232). Each route has
 * a case in tests/Isolation/BillingPaymentIsolationTest.php.
 */
Route::middleware(['auth:web', 'can:sistem.langganan', 'lang:BillingSekolah'])
    ->prefix('langganan')
    ->group(static function (): void {
        Route::get('/', [LanggananController::class, 'show'])->name('langganan');
        Route::post('tagihan', [LanggananController::class, 'openInvoice'])->middleware('throttle:20,1')->name('langganan.tagihan.buat');
        Route::post('pembayaran', [LanggananController::class, 'storePayment'])->middleware('throttle:20,1')->name('langganan.pembayaran.kirim');
    });
