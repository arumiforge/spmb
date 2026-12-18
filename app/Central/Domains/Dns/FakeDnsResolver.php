<?php

declare(strict_types=1);

namespace App\Central\Domains\Dns;

use App\Central\Models\Domain;

/**
 * In-memory DNS for tests and local browser tests (D-220). A host answers what set() gave it; an unknown host
 * answers one A record (127.0.0.1) unless strict() was called, then it does not resolve.
 */
final class FakeDnsResolver implements DnsResolver
{
    /** @var array<string, list<DnsAnswer>> */
    private array $answers = [];

    private bool $strict = false;

    public function set(string $host, DnsAnswer ...$answers): self
    {
        $this->answers[Domain::normalizeHost($host)] = array_values($answers);

        return $this;
    }

    public function strict(): self
    {
        $this->strict = true;

        return $this;
    }

    public function lookup(string $host): array
    {
        $host = Domain::normalizeHost($host);

        return $this->answers[$host] ?? ($this->strict ? [] : [new DnsAnswer('A', '127.0.0.1')]);
    }
}
