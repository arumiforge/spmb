<?php

declare(strict_types=1);

namespace App\Central\Billing\School\Http;

/**
 * Lines of lang/id/BillingSekolah.php for server-side messages (`:name` placeholders).
 */
final class LanggananCopy
{
    /**
     * @param  array<string, string|int>  $replace
     */
    public static function get(string $key, array $replace = []): string
    {
        $line = __('BillingSekolah.'.$key, $replace);

        return is_string($line) ? $line : 'BillingSekolah.'.$key;
    }
}
