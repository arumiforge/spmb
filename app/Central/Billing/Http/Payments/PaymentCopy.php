<?php

declare(strict_types=1);

namespace App\Central\Billing\Http\Payments;

/**
 * Lines of lang/id/BillingPembayaran.php for server-side messages (`:name` placeholders).
 */
final class PaymentCopy
{
    /**
     * @param  array<string, string|int>  $replace
     */
    public static function get(string $key, array $replace = []): string
    {
        $line = __('BillingPembayaran.'.$key, $replace);

        return is_string($line) ? $line : 'BillingPembayaran.'.$key;
    }
}
