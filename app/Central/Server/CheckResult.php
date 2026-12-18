<?php

declare(strict_types=1);

namespace App\Central\Server;

/**
 * One health check: its status and how long it took in milliseconds.
 */
final readonly class CheckResult
{
    /**
     * @param  'ok'|'fail'|'skip'  $status
     */
    public function __construct(
        public string $status,
        public int $milliseconds,
    ) {}
}
