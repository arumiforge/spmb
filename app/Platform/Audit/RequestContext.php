<?php

declare(strict_types=1);

namespace App\Platform\Audit;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Request id, IP address and user agent of the current request (D-184). Bound scoped, so Octane and queue workers
 * start every request and job with a fresh instance. Filled from the routed request (RouteMatched); queued jobs take
 * over the request id of the request that dispatched them. The id comes from an `X-Request-Id` header when it is a
 * plain token, else a new UUID.
 */
final class RequestContext
{
    public const string HEADER = 'X-Request-Id';

    private ?string $requestId = null;

    private ?string $ipAddress = null;

    private ?string $userAgent = null;

    private bool $http = false;

    public function capture(Request $request): void
    {
        $this->http = true;
        $this->requestId = $this->validId($request->header(self::HEADER)) ?? (string) Str::uuid7();
        $this->ipAddress = $request->ip();
        $userAgent = $request->userAgent();
        $this->userAgent = $userAgent === null || $userAgent === '' ? null : Str::limit($userAgent, 1000, '');
    }

    public function requestId(): string
    {
        return $this->requestId ??= (string) Str::uuid7();
    }

    /**
     * Replaces the request id (a queued job running for the request that dispatched it) and returns the previous one.
     */
    public function useRequestId(?string $requestId): ?string
    {
        $previous = $this->requestId;
        $this->requestId = $this->validId($requestId) ?? $previous;

        return $previous;
    }

    public function restoreRequestId(?string $requestId): void
    {
        $this->requestId = $requestId;
    }

    public function ipAddress(): ?string
    {
        return $this->ipAddress;
    }

    public function userAgent(): ?string
    {
        return $this->userAgent;
    }

    /**
     * Whether a routed HTTP request is being handled in this scope.
     */
    public function isHttp(): bool
    {
        return $this->http;
    }

    private function validId(mixed $id): ?string
    {
        return is_string($id) && preg_match('/^[A-Za-z0-9._:-]{1,128}$/', $id) === 1 ? $id : null;
    }
}
