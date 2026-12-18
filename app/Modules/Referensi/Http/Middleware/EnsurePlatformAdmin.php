<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stand-in for the Platform Admin check until R5 brings the `platform` guard and platform admins: the request goes
 * on only when that guard is configured and signed in; anyone else gets a 404, so the page stays hidden.
 *
 * TODO(R5): replace this middleware with R5's platform auth middleware (and its platform permission check, when the
 * platform user model has one) in Routes/platform.php, then delete it.
 */
final class EnsurePlatformAdmin
{
    public const string GUARD = 'platform';

    public function handle(Request $request, Closure $next): Response
    {
        if (! is_array(config('auth.guards.'.self::GUARD)) || ! Auth::guard(self::GUARD)->check()) {
            abort(Response::HTTP_NOT_FOUND);
        }

        /** @var Response */
        return $next($request);
    }
}
