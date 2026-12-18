<?php

declare(strict_types=1);

namespace App\Central\Billing\Payments;

use RuntimeException;

/**
 * A payment cannot be sent, recorded or decided in its current state (one pending payment per subscription, only a
 * pending payment can be confirmed or rejected, no subscription). `reason` is a key of the page's copy file.
 */
final class PaymentRefused extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct('Payment refused: '.$reason);
    }
}
