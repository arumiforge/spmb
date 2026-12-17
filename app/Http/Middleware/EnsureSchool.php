<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Spatie\Multitenancy\Http\Middleware\NeedsTenant;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware `school`: the route belongs to a school and needs a current school. On a central host the
 * route does not exist for the visitor, so the answer is the same neutral 404 as for an unknown host.
 */
final class EnsureSchool extends NeedsTenant
{
    public function handleInvalidRequest(): Response
    {
        return response()->view('errors.school-not-found', [], Response::HTTP_NOT_FOUND);
    }
}
