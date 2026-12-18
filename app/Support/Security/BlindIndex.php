<?php

declare(strict_types=1);

namespace App\Support\Security;

use App\Central\Models\School;
use RuntimeException;

/**
 * Blind indexes of encrypted identity numbers (D-240, rewrite plan §6.2): NIK, NISN and KK numbers are stored
 * encrypted, so lookups and duplicate checks compare a keyed hash instead. The hash is HMAC-SHA256 of the value with
 * only its digits kept, under a key of the current school: `HMAC-SHA256(school uuid, BLIND_INDEX_KEY)`. The same number
 * gives the same index within one school and a different one in another school; the first 32 hex characters are
 * stored (`*_bidx varchar(32)`).
 *
 * Stateless: the school is read on every call (Octane-safe).
 */
final class BlindIndex
{
    public const int LENGTH = 32;

    /**
     * Blind index of an identity number of the current school. Throws without a current school or key.
     */
    public static function for(string $value): string
    {
        return substr(hash_hmac('sha256', self::digits($value), self::schoolKey()), 0, self::LENGTH);
    }

    /**
     * Blind index or null for an empty value (only digits count).
     */
    public static function forNullable(?string $value): ?string
    {
        return $value === null || self::digits($value) === '' ? null : self::for($value);
    }

    /**
     * The value with every character but the digits removed (`3301 0101-0101 0001` → `3301010101010001`).
     */
    public static function digits(string $value): string
    {
        return (string) preg_replace('/\D+/', '', $value);
    }

    /**
     * A person's name for duplicate checks (`students.name_key`): lower case, accents folded to ASCII, apostrophes
     * removed, other punctuation turned into spaces, single spaces (`  Zaenal  Ma’ruf-Ali ` → `zaenal maruf ali`).
     */
    public static function normalisedName(string $name): string
    {
        $ascii = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $name);
        $ascii = is_string($ascii) ? $ascii : mb_strtolower($name);
        $ascii = (string) preg_replace("/['`\x{2018}\x{2019}]/u", '', $ascii);
        $ascii = (string) preg_replace('/[^a-z0-9]+/', ' ', $ascii);

        return trim($ascii);
    }

    private static function schoolKey(): string
    {
        $school = School::current();

        if (! $school instanceof School) {
            throw new RuntimeException('A blind index needs a current school.');
        }

        $key = config('app.blind_index_key');

        if (! is_string($key) || $key === '') {
            throw new RuntimeException('BLIND_INDEX_KEY is not set; blind indexes cannot be computed.');
        }

        return hash_hmac('sha256', (string) $school->id, $key, true);
    }
}
