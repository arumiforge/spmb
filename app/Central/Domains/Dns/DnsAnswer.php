<?php

declare(strict_types=1);

namespace App\Central\Domains\Dns;

/**
 * One answer of a public DNS lookup: type (A, AAAA or CNAME) and value (an address or the CNAME target).
 */
final readonly class DnsAnswer
{
    public function __construct(
        public string $type,
        public string $value,
    ) {}
}
