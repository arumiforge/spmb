<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Applicant\Http\Middleware;

use App\Http\Frontend\Locales;
use App\Http\Frontend\PublicRoute;
use App\Modules\Pendaftaran\Access\AccessLink;
use App\Modules\Pendaftaran\Applicant\Session\ApplicantSession;
use App\Modules\Pendaftaran\Models\Registration;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * Routes of the applicant's own pages (D-245): without a live ApplicantSession the browser goes back to Cek Status
 * (flash `applicant_expired` when the access ran out); with one, the registration is on the request attribute
 * ATTRIBUTE and the access is kept alive. Every answer is private, not cached and not indexed.
 */
final class EnsureApplicantSession
{
    public const string ATTRIBUTE = 'applicant.registration';

    /**
     * @param  Closure(Request): mixed  $next
     */
    public function handle(Request $request, Closure $next): mixed
    {
        $access = resolve(ApplicantSession::class);
        $registration = $access->current();

        if (! $registration instanceof Registration) {
            if ($access->expired()) {
                $access->end();
                $request->session()->flash('applicant_expired', true);
            }

            $response = $request->expectsJson() && ! $request->header('X-Inertia')
                ? response()->json(['message' => __('Sesi sudah berakhir. Silakan masuk lagi lewat Cek Status.')], 401)
                : redirect()->to($this->statusUrl());

            return $this->private($response);
        }

        $access->touch();
        $request->attributes->set(self::ATTRIBUTE, $registration);

        $response = $next($request);

        return $response instanceof Response ? $this->private($response) : $response;
    }

    /** The registration the middleware found (call only behind this middleware). */
    public static function registration(Request $request): Registration
    {
        $registration = $request->attributes->get(self::ATTRIBUTE);

        abort_unless($registration instanceof Registration, 403);

        return $registration;
    }

    private function statusUrl(): string
    {
        $locale = Locales::current();
        $name = PublicRoute::name(AccessLink::STATUS_ROUTE, $locale);

        return route(Route::has($name) ? $name : AccessLink::STATUS_ROUTE);
    }

    private function private(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
