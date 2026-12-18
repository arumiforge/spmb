<?php

declare(strict_types=1);

use App\Central\Billing\Http\Payments\PaymentActionController;
use App\Central\Billing\Http\Payments\PaymentController;
use App\Central\Billing\Http\PlatformRoutes;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;

/*
 * Platform "Pembayaran" (D-233): every school's subscription payments, their proofs (streamed from the school's own
 * storage), recording a payment by hand, confirming and rejecting. Platform Admin only, on the central hosts. The
 * invoice and receipt PDFs under the same prefix are in dokumen.php. Every route has an entry in
 * tests/Isolation/RouteCoverage.php (R9 Pembayaran) and a case in tests/Isolation/BillingPaymentIsolationTest.php.
 */
PlatformRoutes::group('BillingPembayaran', static function (bool $named): void {
    $as = static fn (RoutingRoute $route, string $name): RoutingRoute => $named ? $route->name('platform.pembayaran.'.$name) : $route;

    Route::prefix('pembayaran')->group(static function () use ($as): void {
        $as(Route::get('/', [PaymentController::class, 'index']), 'index');
        $as(Route::post('/', [PaymentActionController::class, 'store'])->middleware('throttle:20,1'), 'store');
        $as(Route::get('{payment}', [PaymentController::class, 'show'])->whereNumber('payment'), 'show');
        $as(Route::get('{payment}/bukti/{proof}', [PaymentController::class, 'proof'])->whereNumber(['payment', 'proof']), 'bukti');
        $as(Route::post('{payment}/terima', [PaymentActionController::class, 'confirm'])->whereNumber('payment')->middleware('throttle:20,1'), 'confirm');
        $as(Route::post('{payment}/tolak', [PaymentActionController::class, 'reject'])->whereNumber('payment')->middleware('throttle:20,1'), 'reject');
    });
});
