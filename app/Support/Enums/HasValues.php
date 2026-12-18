<?php

declare(strict_types=1);

namespace App\Support\Enums;

use BackedEnum;

/**
 * Lists the values of a string-backed enum (status codes stored as `text` + CHECK, rewrite plan §6.1).
 *
 * @phpstan-require-implements BackedEnum
 */
trait HasValues
{
    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (BackedEnum $case): string => (string) $case->value, self::cases());
    }
}
