<?php

declare(strict_types=1);

namespace App\Central\Domains\Cloudflare;

/**
 * A DNS zone (one registered domain) in the platform's Cloudflare account.
 */
final readonly class Zone
{
    public function __construct(
        public string $id,
        public string $name,
    ) {}
}
