<?php

declare(strict_types=1);

namespace App\Central\Billing\Payments;

use App\Central\Billing\Models\Payment;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A subscription payment was confirmed (D-233): the subscription is extended, the invoice paid and the receipt
 * numbered. Dispatched only once the central transaction has committed, so listeners (notifications, R9 reminders)
 * never see a confirmation that was rolled back.
 */
final readonly class PaymentConfirmed implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public Payment $payment) {}
}
