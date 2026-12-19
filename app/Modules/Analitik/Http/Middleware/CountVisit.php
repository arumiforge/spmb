<?php

declare(strict_types=1);

namespace App\Modules\Analitik\Http\Middleware;

use App\Auth\AuthContext;
use App\Central\Models\School;
use App\Http\Frontend\PublicRoute;
use App\Modules\Analitik\Enums\BreakdownDimension;
use App\Modules\Analitik\Providers\AnalitikServiceProvider;
use App\Modules\Analitik\Support\UserAgent;
use App\Modules\Analitik\Support\Visit;
use App\Modules\Analitik\Support\VisitBuffer;
use App\Platform\Modules\ModuleManager;
use App\Tenancy\Tasks\SetLocaleAndTimezoneTask;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Counts a view of a public page (D-106, D-236). Pushed onto the `web` group by AnalitikServiceProvider; it does
 * nothing for any other route. The decision is made once the response exists, the Valkey writes happen in
 * terminate(), after the response was sent.
 *
 * Counted: GET (not HEAD) of a public page (PublicRoute::isPublic) answered 200 with either a full HTML page or an
 * Inertia page visit (a link followed inside the site, so page views are the same whether the first page or a later
 * one), while the Analitik module is on for the school. Not counted: Inertia partial reloads (same page, some props),
 * prefetches (`Purpose`/`Sec-Purpose: prefetch`), other fetches, redirects and errors, bots (UserAgent::isBot, an
 * empty browser string included) and anyone signed in.
 *
 * Nothing about the visitor is stored: no IP, no browser string, no cookie. See VisitBuffer for the daily hash.
 */
final readonly class CountVisit
{
    /** Request attribute carrying the Visit from handle() to terminate(). */
    public const string ATTRIBUTE = 'analitik.visit';

    public function __construct(private ModuleManager $modules, private VisitBuffer $buffer) {}

    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        try {
            $visit = $this->visit($request, $response);

            if ($visit instanceof Visit) {
                $request->attributes->set(self::ATTRIBUTE, $visit);
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        return $response;
    }

    public function terminate(Request $request): void
    {
        $visit = $request->attributes->get(self::ATTRIBUTE);
        $request->attributes->remove(self::ATTRIBUTE);

        if (! $visit instanceof Visit) {
            return;
        }

        try {
            $this->buffer->record($visit);
        } catch (Throwable $exception) {
            // Counting never breaks a page.
            report($exception);
        }
    }

    private function visit(Request $request, Response $response): ?Visit
    {
        if (! $this->isPageView($request, $response) || UserAgent::isBot($request->userAgent())) {
            return null;
        }

        $school = School::current();

        if (! $school instanceof School || $this->isSignedIn() || ! $this->modules->isEnabled(AnalitikServiceProvider::KEY)) {
            return null;
        }

        return new Visit(
            schoolId: $school->id,
            date: CarbonImmutable::now($this->timezone())->toDateString(),
            ip: (string) $request->ip(),
            userAgent: (string) $request->userAgent(),
            breakdowns: $this->breakdowns($request),
        );
    }

    private function isPageView(Request $request, Response $response): bool
    {
        if ($request->getMethod() !== 'GET' || ! PublicRoute::isPublic($request) || $response->getStatusCode() !== 200) {
            return false;
        }

        $purpose = strtolower(($request->headers->get('Purpose') ?? '').' '.($request->headers->get('Sec-Purpose') ?? ''));

        if (str_contains($purpose, 'prefetch') || str_contains($purpose, 'prerender')) {
            return false;
        }

        if ($request->headers->has('X-Inertia')) {
            return ! $request->headers->has('X-Inertia-Partial-Component')
                && $response->headers->get('X-Inertia') === 'true';
        }

        $destination = strtolower($request->headers->get('Sec-Fetch-Dest') ?? '');

        return ($destination === '' || $destination === 'document')
            && str_contains(strtolower($response->headers->get('Content-Type') ?? ''), 'text/html');
    }

    private function isSignedIn(): bool
    {
        return array_any([AuthContext::SCHOOL_GUARD, AuthContext::PLATFORM_GUARD], fn (string $guard) => Auth::guard($guard)->check());
    }

    /**
     * @return array<value-of<BreakdownDimension>, string>
     */
    private function breakdowns(Request $request): array
    {
        $route = $request->route();
        $name = $route instanceof Route ? $route->getName() : null;

        $breakdowns = [
            BreakdownDimension::Page->value => is_string($name) && $name !== ''
                ? mb_substr(PublicRoute::baseName($name), 0, VisitBuffer::MAX_VALUE_LENGTH)
                : VisitBuffer::OTHER,
        ];

        $referrer = $this->referrer($request);

        if ($referrer !== null) {
            $breakdowns[BreakdownDimension::Referrer->value] = $referrer;
        }

        $breakdowns[BreakdownDimension::Device->value] = UserAgent::device($request->userAgent());
        $breakdowns[BreakdownDimension::Language->value] = app()->getLocale();

        return $breakdowns;
    }

    /**
     * Host of an external referrer (without `www.`), DIRECT without one, OTHER for one that cannot be read; null for
     * a page of the same host, so the referrer totals count how visitors arrive, not every page they open.
     */
    private function referrer(Request $request): ?string
    {
        $referrer = $request->headers->get('Referer') ?? '';

        if ($referrer === '') {
            return VisitBuffer::DIRECT;
        }

        $host = parse_url($referrer, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return VisitBuffer::OTHER;
        }

        $host = rtrim(strtolower($host), '.');

        if ($host === strtolower($request->getHost())) {
            return null;
        }

        if (str_starts_with($host, 'www.')) {
            $host = substr($host, 4);
        }

        return preg_match('/\A[a-z0-9.-]{1,'.VisitBuffer::MAX_VALUE_LENGTH.'}\z/', $host) === 1 ? $host : VisitBuffer::OTHER;
    }

    private function timezone(): string
    {
        $zone = config(SetLocaleAndTimezoneTask::DISPLAY_TIMEZONE_KEY);

        return is_string($zone) && $zone !== '' ? $zone : SetLocaleAndTimezoneTask::DEFAULT_DISPLAY_TIMEZONE;
    }
}
