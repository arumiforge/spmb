<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Access;

use App\Http\Frontend\Locales;
use App\Http\Frontend\PublicRoute;
use Illuminate\Support\Facades\Route;

/**
 * Links shown to the applicant after submit (D-241). The seam for R12: R12 adds the private link page
 * (`/tautan/{token}`, route ROUTE with parameter `token`) and Cek Status (`/cek-status`, route STATUS_ROUTE); until a
 * route exists the private link is built from its path and the Cek Status link is left out.
 */
final class AccessLink
{
    /** Route of the applicant's private link page (R12), one parameter `token`. */
    public const string ROUTE = 'pendaftaran.tautan';

    /** Path of the private link page, used while ROUTE does not exist yet. */
    public const string PATH = 'tautan';

    /** Route of the Cek Status page (R12). */
    public const string STATUS_ROUTE = 'cek-status';

    /** The private link for `$token` in `$locale` (absolute URL). */
    public static function forToken(string $token, ?string $locale = null): string
    {
        $locale ??= Locales::current();
        $name = PublicRoute::name(self::ROUTE, $locale);

        if (Route::has($name)) {
            return route($name, ['token' => $token]);
        }

        if (Route::has(self::ROUTE)) {
            return route(self::ROUTE, ['token' => $token]);
        }

        return url(PublicRoute::uri(self::PATH.'/'.$token, $locale));
    }

    /** The Cek Status page in `$locale`, or null while it does not exist. */
    public static function status(?string $locale = null): ?string
    {
        $locale ??= Locales::current();

        foreach ([PublicRoute::name(self::STATUS_ROUTE, $locale), self::STATUS_ROUTE] as $name) {
            if (Route::has($name)) {
                return route($name);
            }
        }

        return null;
    }
}
