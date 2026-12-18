<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Masking for values shown to people who must not see them in full: secrets in settings, phone numbers in lists,
 * NIK/NISN in tables (rewrite plan §5, §6.2; F-013). Only the last four characters stay visible.
 */
final class Mask
{
    public const string BULLETS = '••••';

    /**
     * `••••1234`. Values of at most `$minLength` characters are hidden completely, so a short secret is never shown
     * whole. Null and empty values stay as they are (nothing to hide).
     */
    public static function lastFour(?string $value, int $minLength = 8): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        if (mb_strlen($value) <= $minLength) {
            return self::BULLETS;
        }

        return self::BULLETS.mb_substr($value, -4);
    }

    /**
     * Masks any scalar or list value (arrays are masked per item); used for secret settings and audit diffs.
     */
    public static function value(mixed $value): mixed
    {
        return match (true) {
            is_string($value) => self::lastFour($value),
            is_int($value), is_float($value) => self::lastFour((string) $value),
            is_array($value) => array_map(self::value(...), $value),
            default => $value === null ? null : self::BULLETS,
        };
    }
}
