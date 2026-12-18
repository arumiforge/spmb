<?php

declare(strict_types=1);

use App\Central\Billing\Http\Documents\BillingPdfController;
use App\Central\Billing\Http\PlatformRoutes;
use Illuminate\Support\Facades\Route;

/*
 * Invoice and receipt PDFs of every school for the Platform Admin (central hosts, guard `platform`, D-233).
 * Names `platform.pembayaran.tagihan.pdf` and `platform.pembayaran.kuitansi.pdf` on the first central host only.
 */
PlatformRoutes::group('BillingPembayaran', static function (bool $named): void {
    $invoice = Route::get('pembayaran/tagihan/{invoice}/pdf', [BillingPdfController::class, 'invoice'])->whereNumber('invoice');
    $receipt = Route::get('pembayaran/{payment}/kuitansi/pdf', [BillingPdfController::class, 'receipt'])->whereNumber('payment');

    if ($named) {
        $invoice->name('platform.pembayaran.tagihan.pdf');
        $receipt->name('platform.pembayaran.kuitansi.pdf');
    }
});
