<?php

declare(strict_types=1);

namespace App\Central\Domains;

/**
 * Lines of lang/id/PlatformDomain.php for server-side messages (`:name` placeholders).
 */
final class Copy
{
    /**
     * @param  array<string, string|int>  $replace
     */
    public static function get(string $key, array $replace = []): string
    {
        $line = __('PlatformDomain.'.$key, $replace);

        return is_string($line) ? $line : 'PlatformDomain.'.$key;
    }
}
