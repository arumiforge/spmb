<?php

declare(strict_types=1);

namespace App\Central\Support\Http;

use Illuminate\Support\Facades\Route;

/**
 * Where a support hand-over lands and where a closed support session goes, on the school host. The staff dashboard
 * (`dasbor`) and sign-in (`masuk`) routes are used once they exist; the school's home page until then.
 */
final class SupportRedirects
{
    public const string DASHBOARD_ROUTE = 'dasbor';

    public const string LOGIN_ROUTE = 'masuk';

    public static function afterSignIn(): string
    {
        return self::named(self::DASHBOARD_ROUTE);
    }

    public static function signedOut(): string
    {
        return self::named(self::LOGIN_ROUTE);
    }

    private static function named(string $name): string
    {
        return Route::has($name) ? route($name, [], false) : '/';
    }
}
