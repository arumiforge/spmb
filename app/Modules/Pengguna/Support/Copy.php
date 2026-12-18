<?php

declare(strict_types=1);

namespace App\Modules\Pengguna\Support;

/**
 * Lines of lang/<locale>/Pengguna.php for server-side messages (`:name` placeholders).
 */
final class Copy
{
    /**
     * @param  array<string, string|int>  $replace
     */
    public static function get(string $key, array $replace = []): string
    {
        $line = __('Pengguna.'.$key, $replace);

        return is_string($line) ? $line : 'Pengguna.'.$key;
    }
}
