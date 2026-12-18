<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Frontend\Translations;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware `lang:<Group>,<Group>`: adds these translation groups to the page's shared prop `t`
 * (App\Http\Frontend\Translations; App and Kit are always there).
 */
final class ShareTranslations
{
    public function handle(Request $request, Closure $next, string ...$groups): Response
    {
        Translations::share($request, ...$groups);

        /** @var Response */
        return $next($request);
    }
}
