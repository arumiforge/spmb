<?php

declare(strict_types=1);

namespace App\Modules\Tes\Scores;

/**
 * Exact numbers with at most two decimals (scores, weights, totals), counted as whole hundredths: never floats. Staff
 * may type a comma or a dot as the decimal mark; pages show the Indonesian comma without trailing zeros.
 */
final class Decimal
{
    private const string TYPED = '/\A(-?)(\d{1,6})(?:[.,](\d{1,2}))?\z/';

    /** What staff typed as hundredths ("87,5" → 8750), or null when it is not such a number. */
    public static function parse(string $typed): ?int
    {
        if (preg_match(self::TYPED, trim($typed), $parts) !== 1) {
            return null;
        }

        $hundredths = (int) $parts[2] * 100 + (int) str_pad($parts[3] ?? '', 2, '0');

        return $parts[1] === '-' ? -$hundredths : $hundredths;
    }

    /** A stored value ("87.50") as hundredths; it always fits. */
    public static function stored(string $value): int
    {
        return self::parse($value) ?? 0;
    }

    /** Hundredths as PostgreSQL and the model cast write them: 8750 → "87.50". */
    public static function db(int $hundredths): string
    {
        $size = abs($hundredths);

        return sprintf('%s%d.%02d', $hundredths < 0 ? '-' : '', intdiv($size, 100), $size % 100);
    }

    /** A stored value for people: "87.50" → "87,5", "90.00" → "90". */
    public static function plain(string $stored): string
    {
        return str_replace('.', ',', str_contains($stored, '.') ? rtrim(rtrim($stored, '0'), '.') : $stored);
    }

    /** Whole division rounded half away from zero; the divisor is positive. */
    public static function divide(int $dividend, int $divisor): int
    {
        $rounded = intdiv(2 * abs($dividend) + $divisor, 2 * $divisor);

        return $dividend < 0 ? -$rounded : $rounded;
    }
}
