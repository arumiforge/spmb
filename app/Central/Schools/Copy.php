<?php

declare(strict_types=1);

namespace App\Central\Schools;

/**
 * Lines of lang/id/PlatformSekolah.php for server-side messages (`:name` placeholders).
 */
final class Copy
{
    /**
     * @param  array<string, string|int>  $replace
     */
    public static function get(string $key, array $replace = []): string
    {
        $line = __('PlatformSekolah.'.$key, $replace);

        return is_string($line) ? $line : 'PlatformSekolah.'.$key;
    }
}
