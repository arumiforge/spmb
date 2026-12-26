<?php

declare(strict_types=1);

namespace App\Central\Ai;

/**
 * Lines of lang/id/PlatformAi.php for server-side messages (`:name` placeholders).
 */
final class AiCopy
{
    /**
     * @param  array<string, string|int>  $replace
     */
    public static function get(string $key, array $replace = []): string
    {
        $line = __('PlatformAi.'.$key, $replace);

        return is_string($line) ? $line : 'PlatformAi.'.$key;
    }
}
