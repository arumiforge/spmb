<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Platform\Audit\RequestContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * First global middleware (D-184): gives every request one id, taken from a valid incoming `X-Request-Id` header or
 * newly made, for the audit log and the logs, and sends it back in the `X-Request-Id` response header. The inner
 * pipeline turns exceptions into responses, so error pages carry the header too.
 */
final readonly class AssignRequestId
{
    public function __construct(private RequestContext $context) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $this->context->capture($request);

        $response = $next($request);
        $response->headers->set(RequestContext::HEADER, $this->context->requestId());

        return $response;
    }
}
