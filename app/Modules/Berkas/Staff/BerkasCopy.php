<?php

declare(strict_types=1);

namespace App\Modules\Berkas\Staff;

/**
 * Lines of lang/<locale>/BerkasStaf.php for server-side text, with `{name}` placeholders like the frontend.
 */
final class BerkasCopy
{
    /**
     * @param  array<string, string|int>  $replace
     */
    public static function get(string $key, array $replace = []): string
    {
        $line = __('BerkasStaf.'.$key);

        if (! is_string($line)) {
            return 'BerkasStaf.'.$key;
        }

        $pairs = [];

        foreach ($replace as $name => $value) {
            $pairs['{'.$name.'}'] = (string) $value;
        }

        return strtr($line, $pairs);
    }
}
