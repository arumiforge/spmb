<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Applicant\Status;

use App\Http\Frontend\Locales;
use App\Http\Frontend\PublicRoute;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * Language and links of the status page (D-246). The pages are public routes in three languages; the PUT and POST
 * routes have no language prefix, so their forms send the page's `locale`.
 */
final class StatusLinks
{
    public const string DATA = 'cek-status.data';

    public const string EDIT = 'cek-status.ubah';

    /** The page's language sent with a form, or the default language. */
    public static function locale(Request $request): string
    {
        $locale = $request->input('locale');

        return is_string($locale) && Locales::isKnown($locale) ? $locale : Locales::DEFAULT;
    }

    /** The status page in `$locale`. */
    public static function data(string $locale): string
    {
        return route(PublicRoute::name(self::DATA, $locale));
    }

    /** The corrections page in `$locale`. */
    public static function edit(string $locale): string
    {
        return route(PublicRoute::name(self::EDIT, $locale));
    }

    /** A route of another part of R12 (`cek-status.tautan-baru`, `cek-status.keluar`), or null while it is missing. */
    public static function optional(string $name): ?string
    {
        return Route::has($name) ? route($name) : null;
    }
}
