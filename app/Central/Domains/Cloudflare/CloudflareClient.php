<?php

declare(strict_types=1);

namespace App\Central\Domains\Cloudflare;

/**
 * The parts of the Cloudflare API the domain automation uses (D-166, D-220): zones and DNS records of the
 * platform's account and the ingress list of its tunnel. Every method throws CloudflareException with a plain
 * message on failure. HttpCloudflareClient talks to the API; FakeCloudflareClient keeps everything in memory.
 */
interface CloudflareClient
{
    /**
     * The zone of the account that holds `$host` (the longest matching zone name), or null.
     */
    public function findZone(string $host): ?Zone;

    /**
     * @return list<DnsRecord> records named exactly `$host`
     */
    public function dnsRecords(Zone $zone, string $host): array;

    /**
     * Makes sure `$host` is a proxied CNAME to `$target`: creates it, or changes a CNAME that points elsewhere.
     * Refuses (CloudflareException) when another record type (A, AAAA) already uses the name.
     *
     * @return 'created'|'updated'|'unchanged'
     */
    public function ensureCname(Zone $zone, string $host, string $target): string;

    /**
     * @return list<IngressRule> the tunnel's ingress list in order (the catch-all rule last)
     */
    public function ingress(): array;

    /**
     * Makes sure the tunnel's ingress list has a rule `$host` → `$service`, added before the catch-all rule.
     * Other rules and settings stay as they are.
     *
     * @return 'created'|'updated'|'unchanged'
     */
    public function ensureIngress(string $host, string $service): string;
}
