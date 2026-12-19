<?php

declare(strict_types=1);

namespace App\Modules\Statistik\Support;

/**
 * Hides small groups before a count leaves the server (D-111, D-152, D-262): a count of one or two becomes the text
 * "< 3" in page props and CSV files, so no child can be picked out from a number. Zero stays zero (it names
 * nobody). Lists sorted by count put the hidden groups after the shown ones, in name order, so their order does not
 * give away which one is larger.
 */
final class SmallCounts
{
    /** Smallest count that is shown as a number. */
    public const int SHOWN_FROM = 3;

    /** What a hidden count shows instead. */
    public const string HIDDEN = '< 3';

    public static function hides(int $count): bool
    {
        return $count > 0 && $count < self::SHOWN_FROM;
    }

    /** The count as it may leave the server: the number, or "< 3". */
    public static function value(int $count): int|string
    {
        return self::hides($count) ? self::HIDDEN : $count;
    }

    /**
     * Rows with their counts replaced by safe values. With `$byCount` the groups are sorted: shown counts first,
     * largest first, then hidden ones by name (so the order does not tell which hidden group is larger), then the
     * "other" groups ("Sekolah lain", "Belum diisi") at the end in the order given; ties by name.
     *
     * @param  list<array{label: string, count: int, other: bool}>  $rows
     * @return list<array{label: string, value: int|string, other: bool}>
     */
    public static function rows(array $rows, bool $byCount = false): array
    {
        if ($byCount) {
            usort($rows, self::compare(...));
        }

        return array_map(static fn (array $row): array => [
            'label' => $row['label'],
            'value' => self::value($row['count']),
            'other' => $row['other'],
        ], $rows);
    }

    /**
     * Shown counts first (largest first), then hidden ones, then the "other" groups in the order given.
     *
     * @param  array{label: string, count: int, other: bool}  $a
     * @param  array{label: string, count: int, other: bool}  $b
     */
    private static function compare(array $a, array $b): int
    {
        $order = self::rank($a) <=> self::rank($b);

        if ($order === 0 && self::rank($a) === 0) {
            $order = $b['count'] <=> $a['count'];
        }

        if ($order !== 0 || $a['other']) {
            return $order;
        }

        return strnatcasecmp($a['label'], $b['label']);
    }

    /**
     * @param  array{label: string, count: int, other: bool}  $row
     */
    private static function rank(array $row): int
    {
        if ($row['other']) {
            return 2;
        }

        return self::hides($row['count']) ? 1 : 0;
    }
}
