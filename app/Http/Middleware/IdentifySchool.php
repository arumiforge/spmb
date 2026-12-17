<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Central\Models\School;
use App\Tenancy\DomainSchoolFinder;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Global middleware: resolves the school of every request from its host and makes it current (D-165).
 *
 * - central host (CENTRAL_DOMAINS): no school;
 * - a host in central `domains`: that school becomes current;
 * - any other host: a neutral 404 page ("Sekolah tidak ditemukan") before any route runs.
 *
 * Whatever school was current before (a long-running Octane worker, a test) is forgotten first, and the school is
 * forgotten again once the response is sent, so nothing carries over to the next request.
 */
final readonly class IdentifySchool
{
    public function __construct(private DomainSchoolFinder $finder) {}

    public function handle(Request $request, Closure $next): Response
    {
        School::forgetCurrent();

        $host = $request->getHost();

        if ($this->finder->isCentralHost($host)) {
            /** @var Response */
            return $next($request);
        }

        $school = $this->finder->findForHost($host);

        if (! $school instanceof School) {
            return response()->view('errors.school-not-found', [], Response::HTTP_NOT_FOUND);
        }

        $school->makeCurrent();

        /** @var Response */
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        School::forgetCurrent();
    }
}
