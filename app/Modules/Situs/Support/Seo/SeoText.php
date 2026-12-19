<?php

declare(strict_types=1);

namespace App\Modules\Situs\Support\Seo;

use App\Http\Frontend\Locales;
use Illuminate\Support\Facades\Lang;

/**
 * Texts of lang/<locale>/SitusSeo.php in the page language, Indonesian when a key is missing there (the app's own
 * fallback language is English); an empty string when Indonesian has no such key either.
 */
final class SeoText
{
    /**
     * @param  array<string, string>  $replace
     */
    public static function get(string $key, array $replace = []): string
    {
        $key = 'SitusSeo.'.$key;
        $locale = Locales::current();

        foreach (array_unique([$locale, Locales::DEFAULT]) as $code) {
            if (Lang::hasForLocale($key, $code)) {
                $text = Lang::get($key, $replace, $code);

                return is_string($text) ? $text : '';
            }
        }

        return '';
    }
}
