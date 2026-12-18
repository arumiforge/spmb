<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Search;

use App\Modules\Referensi\Support\SearchName;
use Closure;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Trigram search helpers (pg_trgm, D-212). A row matches when its `search_name` contains the typed text, or when the
 * text is close enough to a part of it (`<%`, word similarity), so "berta negri" finds "SD Negeri 1 Berta". The
 * threshold is set with `set_config(…, true)` inside a read-only transaction, so it never outlives the query
 * (Octane keeps connections between requests).
 */
final class Trigram
{
    /** Lowest word similarity that counts as a match (pg_trgm's default 0.6 misses common typos). */
    public const float WORD_THRESHOLD = 0.45;

    /** Characters of the typed text that are read at most. */
    public const int MAX_QUERY = 100;

    /**
     * The searchable form of a typed query: SearchName of its first MAX_QUERY characters.
     */
    public static function text(?string $query): string
    {
        return SearchName::of(mb_substr((string) $query, 0, self::MAX_QUERY));
    }

    /**
     * The WHERE fragment of a trigram match on `search_name` (two bindings: the LIKE pattern and the text). The text
     * holds only `[a-z0-9 ]` (SearchName), so it needs no LIKE escaping.
     *
     * @return array{0: literal-string, 1: list<string>}
     */
    public static function match(string $text): array
    {
        return ['(search_name LIKE ? OR ? <% search_name)', ['%'.$text.'%', $text]];
    }

    /**
     * A score column of a result row (`word_similarity`, `similarity`) as a number; 0 when missing.
     */
    public static function score(Model $row, string $column): float
    {
        $value = $row->getAttribute($column);

        return is_numeric($value) ? (float) $value : 0.0;
    }

    /**
     * Runs `$query` on `$connection` in a transaction with the word similarity threshold set for that transaction
     * only.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $query
     * @return TResult
     */
    public static function within(string $connection, Closure $query): mixed
    {
        return DB::connection($connection)->transaction(static function (ConnectionInterface $db) use ($query): mixed {
            $db->select("SELECT set_config('pg_trgm.word_similarity_threshold', ?, true)", [(string) self::WORD_THRESHOLD]);

            return $query();
        });
    }
}
