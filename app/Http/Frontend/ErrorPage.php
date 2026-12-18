<?php

declare(strict_types=1);

namespace App\Http\Frontend;

use App\Central\Models\School;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Error pages on a school's site: 403, 404, 419, 429, 500 and 503 render the Inertia page `Error` (props `status`
 * and the shared props, translations group `Error`) for browser requests, so visitors keep the school's look and
 * language. JSON requests keep the JSON answer; a 500 with APP_DEBUG keeps the debug page; central hosts and
 * unknown hosts keep the neutral Blade pages. Registered in bootstrap/app.php.
 */
final class ErrorPage
{
    /** @var list<int> */
    public const array STATUSES = [403, 404, 419, 429, 500, 503];

    public static function respond(Response $response, Throwable $e, Request $request): Response
    {
        $status = $response->getStatusCode();

        if (! self::applies($status, $request)) {
            return $response;
        }

        Translations::share($request, 'Error');

        $page = Inertia::render('Error', [
            ...SharedProps::closures($request),
            'errors' => (object) [],
            'status' => $status,
        ])->toResponse($request);

        $page->setStatusCode($status);

        return $page;
    }

    private static function applies(int $status, Request $request): bool
    {
        if (! in_array($status, self::STATUSES, true) || ! School::checkCurrent()) {
            return false;
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return false;
        }

        return $status !== 500 || config('app.debug') !== true;
    }
}
