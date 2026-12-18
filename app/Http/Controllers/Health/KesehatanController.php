<?php

declare(strict_types=1);

namespace App\Http\Controllers\Health;

use App\Central\Server\CheckResult;
use App\Central\Server\HealthChecks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `GET /kesehatan` on the central hosts: the server's own check (`spmb check`, staging stack S2) of everything the
 * app needs. Reachable only from the server itself through 127.0.0.1: a request that came through Cloudflare
 * (`CF-Ray`, `CF-Connecting-IP`) gets a 404.
 *
 * The checks are App\Central\Server\HealthChecks (shared with the "Kondisi server" page). Every check reports only
 * `ok`, `fail` or `skip` (never a message, host or trace). HTTP 200 when every check is ok or skip, 503 otherwise.
 * No school data: the `tenant` connection is never used.
 */
final readonly class KesehatanController
{
    /** Seconds each check may take to connect or answer. */
    public const float TIMEOUT = HealthChecks::TIMEOUT;

    /** Folder on the `local` disk for the storage check's probe file. */
    public const string STORAGE_DIRECTORY = HealthChecks::STORAGE_DIRECTORY;

    public function __construct(private HealthChecks $checks) {}

    public function __invoke(Request $request): JsonResponse
    {
        if ($request->headers->has('CF-Ray') || $request->headers->has('CF-Connecting-IP')) {
            abort(Response::HTTP_NOT_FOUND);
        }

        $checks = array_map(static fn (CheckResult $check): string => $check->status, $this->checks->run());
        $healthy = ! in_array('fail', $checks, true);

        return new JsonResponse(
            ['status' => $healthy ? 'ok' : 'fail', 'checks' => $checks],
            $healthy ? Response::HTTP_OK : Response::HTTP_SERVICE_UNAVAILABLE,
            ['Cache-Control' => 'no-store'],
        );
    }
}
