<?php

declare(strict_types=1);

namespace App\Central\Domains\Cloudflare;

/**
 * One rule of the tunnel's ingress list: a hostname (null for the catch-all rule at the end) and the service the
 * tunnel forwards it to (e.g. `http://127.0.0.1:8150` or `http_status:404`).
 */
final readonly class IngressRule
{
    public function __construct(
        public ?string $hostname,
        public string $service,
    ) {}
}
