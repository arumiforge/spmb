<?php

declare(strict_types=1);

namespace App\Http\Frontend;

use App\Http\Data\UrlsData;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/**
 * The fixed links every page knows (shared prop `urls`), in one place. Each comes from its named route once that
 * route exists and is `#` until then. The sign-in routes of the central host carry no names (one copy per
 * central host), so their paths, the same on every host, are the fallback; the central home page is `/`.
 * The guide link goes to the staff guides (Panduan, D-263) for a signed-in user and to the public applicant guide
 * in the current language for everyone else.
 */
final class Urls
{
    public const string GUIDE = '/panduan';

    public static function data(): UrlsData
    {
        return new UrlsData(
            home: self::named(PublicRoute::name(PublicRoute::HOME, Locales::current()), '/'),
            dashboard: self::named('dasbor', '/'),
            profile: self::named('profil', '/profil'),
            password: self::named('profil', '/profil').'#kata-sandi',
            login: self::named('masuk', '/masuk'),
            logout: self::named('keluar', '/keluar'),
            guide: self::guide(),
        );
    }

    private static function guide(): string
    {
        if (Auth::guard('web')->check() && Route::has('panduan')) {
            return route('panduan', [], false);
        }

        return self::named(PublicRoute::name('situs.panduan', Locales::current()), self::GUIDE);
    }

    private static function named(string $name, string $fallback = '#'): string
    {
        return Route::has($name) ? route($name, [], false) : $fallback;
    }
}
