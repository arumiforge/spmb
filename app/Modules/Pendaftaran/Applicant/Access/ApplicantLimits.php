<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Applicant\Access;

use App\Http\Frontend\Locales;
use Illuminate\Cache\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Named rate limits of the applicant's access routes (D-245), per IP address and per school (the cache store is the
 * school's): Cek Status 10 tries a minute (right or wrong), the private link twice that, a new private link 5 a
 * minute. Over the limit the applicant goes back to the page with a friendly "wait a minute" message instead of an
 * error page. Defined when the limiter is first resolved (PendaftaranServiceProvider), never during boot: that would
 * build its cache store before a worker's cache prefix is set. The closures keep no request state (Octane-safe).
 */
final class ApplicantLimits
{
    public const string SIGN_IN = 'cek-status-masuk';

    public const string LINK = 'cek-status-tautan';

    public const string NEW_LINK = 'cek-status-tautan-baru';

    public const int SIGN_IN_PER_MINUTE = 10;

    public const int LINK_PER_MINUTE = 20;

    public const int NEW_LINK_PER_MINUTE = 5;

    public static function register(RateLimiter $limiter): void
    {
        $limiter->for(self::SIGN_IN, static fn (Request $request): Limit => Limit::perMinute(self::SIGN_IN_PER_MINUTE)
            ->by((string) $request->ip())
            ->response(static fn (Request $request): RedirectResponse => self::refuse(
                ApplicantPages::statusUrl(ApplicantPages::locale($request)),
                ApplicantPages::locale($request),
            )->withInput($request->only('number'))));

        $limiter->for(self::LINK, static fn (Request $request): Limit => Limit::perMinute(self::LINK_PER_MINUTE)
            ->by((string) $request->ip())
            ->response(static fn (): RedirectResponse => self::refuse(
                ApplicantPages::statusUrl(Locales::current()),
                Locales::current(),
            )));

        $limiter->for(self::NEW_LINK, static fn (Request $request): Limit => Limit::perMinute(self::NEW_LINK_PER_MINUTE)
            ->by((string) $request->ip())
            ->response(static fn (Request $request): RedirectResponse => self::refuse(
                ApplicantPages::dataUrl(ApplicantPages::locale($request)),
                ApplicantPages::locale($request),
            )));
    }

    private static function refuse(string $url, string $locale): RedirectResponse
    {
        return ApplicantPages::private(redirect()->to($url)
            ->withErrors(['form' => trans('PendaftaranStatus.errors.throttled', [], $locale)]));
    }
}
