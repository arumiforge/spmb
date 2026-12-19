<?php

declare(strict_types=1);

namespace App\Central\Billing\Payments;

use App\Central\Billing\Enums\PaymentMethod;
use Carbon\CarbonImmutable;

/**
 * What a school's Super Admin or a Platform Admin enters for a payment (validated by the page).
 */
final readonly class PaymentInput
{
    public function __construct(
        public PaymentMethod $method,
        public string $amount,
        public CarbonImmutable $paidOn,
        public ?string $reference = null,
        public ?string $note = null,
    ) {}

    /**
     * A validated amount (digits, at most two decimals) as `numeric(14,2)` text, without going through a float.
     */
    public static function normalAmount(string $value): string
    {
        [$whole, $cents] = array_pad(explode('.', ltrim(trim($value), '+'), 2), 2, '');
        $whole = ltrim($whole, '0');

        return ($whole === '' ? '0' : $whole).'.'.str_pad(substr($cents, 0, 2), 2, '0');
    }
}
