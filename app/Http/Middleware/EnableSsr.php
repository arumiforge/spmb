<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware `ssr`: this page is rendered on the server (D-142: public pages only, for search engines and
 * slow phones). Every other page renders in the browser. When the SSR server is down or slow (timeout
 * `inertia.ssr.timeout`), the page falls back to rendering in the browser.
 */
final class EnableSsr
{
    /** Request attribute read by the SSR switch registered in bootstrap/app.php. */
    public const string ATTRIBUTE = 'frontend.ssr';

    public static function wanted(?Request $request): bool
    {
        return $request?->attributes->get(self::ATTRIBUTE) === true;
    }

    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set(self::ATTRIBUTE, true);

        /** @var Response */
        return $next($request);
    }
}
