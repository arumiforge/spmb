<?php

declare(strict_types=1);

namespace App\Http\Frontend;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;

/**
 * Registers a public page of a school in every language (D-109): `PublicRoute::get('kontak', $action, 'kontak')`
 * gives `/kontak` (`kontak`), `/en/kontak` (`en.kontak`) and `/ar/kontak` (`ar.kontak`). Slugs stay Indonesian.
 * Each route gets the middleware `school`, `locale:<code>` (sets the language, or sends a switched-off language
 * to the Indonesian page), `ssr` (server-side rendering, D-142) and `lang:Publik` (the public translations).
 */
final class PublicRoute
{
    /** Request attribute set by the locale middleware: this request is a public page. */
    public const string ATTRIBUTE = 'frontend.public';

    /** Route name of a school's public home page. */
    public const string HOME = 'beranda';

    /**
     * @param  array<int|string, mixed>|string|Closure  $action
     * @param  list<string>  $middleware  extra route middleware for all three routes
     * @return list<RoutingRoute>
     */
    public static function get(string $uri, array|string|Closure $action, string $name, array $middleware = []): array
    {
        $routes = [];

        foreach (Locales::ALL as $locale) {
            $routes[] = Route::middleware(['school', 'locale:'.$locale, 'ssr', 'lang:Publik', ...$middleware])
                ->get(self::uri($uri, $locale), $action)
                ->name(self::name($name, $locale));
        }

        return $routes;
    }

    /** `beranda` + `en` gives `en.beranda`; Indonesian keeps the plain name. */
    public static function name(string $name, string $locale): string
    {
        return $locale === Locales::DEFAULT ? $name : $locale.'.'.$name;
    }

    /** `/` + `en` gives `en`, `kontak` + `en` gives `en/kontak`. */
    public static function uri(string $uri, string $locale): string
    {
        $uri = trim($uri, '/');

        if ($locale === Locales::DEFAULT) {
            return $uri === '' ? '/' : $uri;
        }

        return $uri === '' ? $locale : $locale.'/'.$uri;
    }

    /** The route name without its language prefix (`en.kontak` gives `kontak`). */
    public static function baseName(string $routeName): string
    {
        foreach (Locales::ALL as $locale) {
            if ($locale !== Locales::DEFAULT && str_starts_with($routeName, $locale.'.')) {
                return substr($routeName, strlen($locale) + 1);
            }
        }

        return $routeName;
    }

    public static function isPublic(Request $request): bool
    {
        return $request->attributes->get(self::ATTRIBUTE) === true;
    }

    /**
     * This page in another language: the same public page, or that language's home page for any other page.
     * `#` when the school has no such page.
     */
    public static function urlIn(Request $request, string $locale): string
    {
        $route = $request->route();

        if (self::isPublic($request) && $route instanceof RoutingRoute && is_string($route->getName())) {
            $name = self::name(self::baseName($route->getName()), $locale);

            if (Route::has($name)) {
                return route($name, $route->parameters(), false);
            }
        }

        $home = self::name(self::HOME, $locale);

        return Route::has($home) ? route($home, [], false) : '#';
    }
}
