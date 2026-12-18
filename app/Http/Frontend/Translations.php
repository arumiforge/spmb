<?php

declare(strict_types=1);

namespace App\Http\Frontend;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Lang;

/**
 * The translation groups sent to the page as the shared prop `t` (lang/<locale>/<Group>.php). App and Kit go to
 * every page; a route or controller adds the other groups it needs with {@see self::share()} or the route
 * middleware `lang:<Group>,<Group>`, so a page never receives every string of the application.
 *
 * Indonesian is the base: the current language overrides it key by key, so a string missing in English or Arabic
 * shows in Indonesian (never in the framework fallback language). Kit has no Indonesian file: its Indonesian
 * defaults live in the UI kit itself.
 */
final class Translations
{
    /** @var list<string> */
    public const array ALWAYS = ['App', 'Kit'];

    /** Request attribute with the extra groups of this request. */
    public const string ATTRIBUTE = 'frontend.translations';

    public static function share(Request $request, string ...$groups): void
    {
        /** @var list<string> $current */
        $current = $request->attributes->get(self::ATTRIBUTE, []);

        $request->attributes->set(self::ATTRIBUTE, array_values(array_unique([...$current, ...$groups])));
    }

    /**
     * @return list<string>
     */
    public static function groups(Request $request): array
    {
        /** @var list<string> $extra */
        $extra = $request->attributes->get(self::ATTRIBUTE, []);

        return array_values(array_unique([...self::ALWAYS, ...$extra]));
    }

    /**
     * @return array<string, array<array-key, mixed>>
     */
    public static function forRequest(Request $request, string $locale): array
    {
        $translations = [];

        foreach (self::groups($request) as $group) {
            $translations[$group] = self::group($group, $locale);
        }

        return $translations;
    }

    /**
     * @return array<array-key, mixed>
     */
    public static function group(string $group, string $locale): array
    {
        $base = self::load($group, Locales::DEFAULT);

        return $locale === Locales::DEFAULT ? $base : array_replace_recursive($base, self::load($group, $locale));
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function load(string $group, string $locale): array
    {
        $lines = Lang::get($group, [], $locale, false);

        return is_array($lines) ? $lines : [];
    }
}
