<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Applicant\Access;

use App\Http\Frontend\Locales;
use App\Http\Frontend\PublicRoute;
use App\Modules\Pendaftaran\Access\AccessLink;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * Addresses, language and headers of the applicant's access routes (D-245). Pages are public routes in three
 * languages; the form posts carry the page's language in the field `locale` (else the language prefix of the page
 * they came from). Stateless.
 */
final class ApplicantPages
{
    /** Route of the applicant's status page (a public page, R12 status page). */
    public const string DATA_ROUTE = 'cek-status.data';

    /** Path of the status page, used while its route does not exist. */
    public const string DATA_PATH = 'cek-status/data';

    /** One-time session values read by the Cek Status and status pages. */
    public const string EXPIRED_FLASH = 'applicant_expired';

    public const string SIGNED_OUT_FLASH = 'applicant_signed_out';

    public const string NEW_LINK_FLASH = 'applicant_new_link';

    /** The Cek Status page in `$locale`. */
    public static function statusUrl(string $locale): string
    {
        return AccessLink::status($locale) ?? url(PublicRoute::uri(AccessLink::STATUS_ROUTE, $locale));
    }

    /** The applicant's status page in `$locale`. */
    public static function dataUrl(string $locale): string
    {
        foreach ([PublicRoute::name(self::DATA_ROUTE, $locale), self::DATA_ROUTE] as $name) {
            if (Route::has($name)) {
                return route($name);
            }
        }

        return url(PublicRoute::uri(self::DATA_PATH, $locale));
    }

    /**
     * The language of a form post: the field `locale`, else the language prefix of the previous page, else
     * Indonesian; a language the school has switched off falls back to Indonesian.
     */
    public static function locale(Request $request): string
    {
        $locale = $request->input('locale');

        if (! is_string($locale) || ! Locales::isKnown($locale)) {
            $path = trim((string) parse_url(url()->previous(), PHP_URL_PATH), '/');
            $prefix = explode('/', $path)[0];
            $locale = Locales::isKnown($prefix) ? $prefix : Locales::DEFAULT;
        }

        return Locales::isEnabled($locale) ? $locale : Locales::DEFAULT;
    }

    /**
     * Marks an answer of the access routes as private: never cached or indexed, and the address (which may hold
     * the private link) never sent on as a referrer.
     *
     * @template T of Response
     *
     * @param  T  $response
     * @return T
     */
    public static function private(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }
}
