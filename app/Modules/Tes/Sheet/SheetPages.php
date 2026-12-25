<?php

declare(strict_types=1);

namespace App\Modules\Tes\Sheet;

/**
 * Splits the rows of an attendance sheet over A4 pages. The PDF engines share no way to repeat a table header or to
 * number pages, so the sheet does it itself: every page is its own table with its own header row and page number, and
 * comes out the same in each engine. Heights are estimates in millimetres, on the safe side: a page may stay a little
 * empty, but no row runs over to a page without a header.
 */
final readonly class SheetPages
{
    /** Room for rows below the letterhead and the session facts, and on a page without them. */
    private const float FIRST_PAGE = 186.0;

    private const float NEXT_PAGE = 248.0;

    /** Totals, signature of the supervisor and print date, under the last row. */
    private const float CLOSING = 58.0;

    /** A row is two lines high at least, so there is room to sign. */
    private const float ROW = 10.8;

    private const float EXTRA_LINE = 4.4;

    /** Rows that move along when the closing part does not fit any more, so it never stands alone. */
    private const int MOVED_ALONG = 3;

    /** Characters that surely fit on one line of the column. */
    private const int NAME_CHARS = 21;

    private const int CLASS_CHARS = 9;

    private const int NUMBER_CHARS = 14;

    /**
     * @template TRow of array{number: string, name: string, classType: string}
     *
     * @param  list<TRow>  $rows
     * @return non-empty-list<list<TRow>>
     */
    public static function split(array $rows): array
    {
        $pages = [];
        $page = [];
        $used = 0.0;

        foreach ($rows as $row) {
            $height = self::height($row);

            if ($page !== [] && $used + $height > self::room(count($pages))) {
                $pages[] = $page;
                $page = [];
                $used = 0.0;
            }

            $page[] = $row;
            $used += $height;
        }

        if ($used + self::CLOSING > self::room(count($pages)) && count($page) > 1) {
            $moved = array_splice($page, -min(self::MOVED_ALONG, count($page) - 1));
            $pages[] = $page;
            $page = $moved;
        }

        $pages[] = $page;

        return $pages;
    }

    private static function room(int $page): float
    {
        return $page === 0 ? self::FIRST_PAGE : self::NEXT_PAGE;
    }

    /**
     * @param  array{number: string, name: string, classType: string}  $row
     */
    private static function height(array $row): float
    {
        $lines = max(
            self::lines($row['name'], self::NAME_CHARS),
            self::lines($row['classType'], self::CLASS_CHARS),
            self::lines($row['number'], self::NUMBER_CHARS),
        );

        return self::ROW + max(0, $lines - 2) * self::EXTRA_LINE;
    }

    /** Lines a text needs when it breaks between words, and inside a word that is too long. */
    private static function lines(string $text, int $chars): int
    {
        $lines = 1;
        $length = 0;

        foreach (preg_split('/\s+/u', trim($text)) ?: [] as $word) {
            $size = mb_strlen($word);

            if ($length > 0 && $length + 1 + $size > $chars) {
                $lines++;
                $length = 0;
            }

            $length += ($length > 0 ? 1 : 0) + $size;

            while ($length > $chars) {
                $lines++;
                $length -= $chars;
            }
        }

        return $lines;
    }
}
