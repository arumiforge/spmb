<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Central\Models\School;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware `central`: the route belongs to the platform (portalspmb.com) and is not served on a
 * school's host.
 */
final class EnsureCentralHost
{
    public function handle(Request $request, Closure $next): Response
    {
        if (School::checkCurrent()) {
            abort(Response::HTTP_NOT_FOUND);
        }

        /** @var Response */
        return $next($request);
    }
}
