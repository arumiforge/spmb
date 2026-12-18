<?php

declare(strict_types=1);

namespace App\Central\Domains\Dns;

/**
 * Public DNS lookups for the domain checklist (D-220). SystemDnsResolver asks the server's resolver;
 * FakeDnsResolver answers from memory in tests.
 */
interface DnsResolver
{
    /**
     * @return list<DnsAnswer> A, AAAA and CNAME answers for `$host`; empty when the name does not resolve
     */
    public function lookup(string $host): array;
}
