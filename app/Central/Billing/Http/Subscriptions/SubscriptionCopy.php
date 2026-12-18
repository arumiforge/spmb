<?php

declare(strict_types=1);

namespace App\Central\Billing\Http\Subscriptions;

/**
 * Lines of lang/id/BillingLangganan.php for server-side messages (`:name` placeholders).
 */
final class SubscriptionCopy
{
    /**
     * @param  array<string, string|int>  $replace
     */
    public static function get(string $key, array $replace = []): string
    {
        $line = __('BillingLangganan.'.$key, $replace);

        return is_string($line) ? $line : 'BillingLangganan.'.$key;
    }
}
