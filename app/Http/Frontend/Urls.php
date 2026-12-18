<?php

declare(strict_types=1);

namespace App\Http\Frontend;

use App\Http\Data\UrlsData;
use Illuminate\Support\Facades\Route;

/**
 * The fixed links every page knows (shared prop `urls`), in one place. Each comes from its named route once that
 * route exists and is `#` until then (staff routes arrive with sign-in in R5).
 */
final class Urls
{
    public const string GUIDE = '/panduan';

    public static function data(): UrlsData
    {
        return new UrlsData(
            home: self::named(PublicRoute::name(PublicRoute::HOME, Locales::current()), '/'),
            dashboard: self::named('dasbor'),
            profile: self::named('profil'),
            password: self::named('profil.kata-sandi'),
            login: self::named('masuk'),
            logout: self::named('keluar'),
            guide: self::named('panduan', self::GUIDE),
        );
    }

    private static function named(string $name, string $fallback = '#'): string
    {
        return Route::has($name) ? route($name, [], false) : $fallback;
    }
}
