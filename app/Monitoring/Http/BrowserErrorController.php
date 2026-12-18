<?php

declare(strict_types=1);

namespace App\Monitoring\Http;

use App\Monitoring\BrowserErrorReporter;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * `POST /errors` on school and central hosts (D-198, D-222): an error from the browser (resources/js/lib/error-
 * reporter.ts). A small JSON report is checked, cut to size, scrubbed and forwarded; always 204, also when no DSN
 * is set (the report is then dropped). Throttled per host and IP address; the CSRF check of the `web` group stays.
 */
final readonly class BrowserErrorController
{
    /** Largest request body accepted, in bytes. */
    public const int MAX_BODY = 16_384;

    /** Characters kept of a stack trace. */
    public const int MAX_STACK = 4_000;

    public function __construct(private BrowserErrorReporter $reporter) {}

    public function __invoke(Request $request): HttpResponse
    {
        abort_if(strlen((string) $request->getContent()) > self::MAX_BODY, Response::HTTP_REQUEST_ENTITY_TOO_LARGE);

        /** @var array{message: string, stack?: string|null, url?: string|null, component?: string|null, release?: string|null} $report */
        $report = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
            'stack' => ['nullable', 'string', 'max:'.self::MAX_BODY],
            'url' => ['nullable', 'string', 'max:2000'],
            'component' => ['nullable', 'string', 'max:100'],
            'release' => ['nullable', 'string', 'max:64'],
        ]);

        if (isset($report['stack'])) {
            $report['stack'] = Str::limit($report['stack'], self::MAX_STACK, '…');
        }

        $this->reporter->report($report);

        return response()->noContent();
    }
}
