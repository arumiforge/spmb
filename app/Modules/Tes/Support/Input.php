<?php

declare(strict_types=1);

namespace App\Modules\Tes\Support;

/** Typed reads of already validated request values (validated arrays are `mixed` to static analysis). */
final class Input
{
    public static function string(mixed $value): string
    {
        return is_string($value) || is_numeric($value) ? (string) $value : '';
    }

    public static function int(mixed $value, int $default = 0): int
    {
        return is_numeric($value) ? (int) $value : $default;
    }

    public static function intOrNull(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }
}
