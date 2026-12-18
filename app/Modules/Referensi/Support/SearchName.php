<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Support;

use Illuminate\Support\Str;

/**
 * The searchable form of a name (D-212): ASCII, lower case, letters and digits only, single spaces. Stored next to
 * the name (`search_name`, trigram index) and applied to the typed query, so "MI Cokroaminoto, Banjar-kulon" and
 * "mi cokroaminoto banjar kulon" meet. Done in PHP because PostgreSQL's unaccent() cannot back an index expression.
 */
final class SearchName
{
    public static function of(?string $text): string
    {
        $ascii = Str::lower(Str::ascii((string) $text));
        $plain = preg_replace('/[^a-z0-9]+/', ' ', $ascii) ?? '';

        return trim($plain);
    }
}
