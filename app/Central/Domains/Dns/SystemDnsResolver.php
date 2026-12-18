<?php

declare(strict_types=1);

namespace App\Central\Domains\Dns;

/**
 * Asks the server's DNS resolver (`dns_get_record`). A failed lookup counts as "does not resolve".
 */
final class SystemDnsResolver implements DnsResolver
{
    public function lookup(string $host): array
    {
        $records = @dns_get_record($host, DNS_A | DNS_AAAA | DNS_CNAME);
        $answers = [];

        foreach (is_array($records) ? $records : [] as $record) {
            $type = is_string($record['type'] ?? null) ? $record['type'] : '';
            $value = match ($type) {
                'A' => $record['ip'] ?? null,
                'AAAA' => $record['ipv6'] ?? null,
                'CNAME' => $record['target'] ?? null,
                default => null,
            };

            if (is_string($value) && $value !== '') {
                $answers[] = new DnsAnswer($type, $value);
            }
        }

        return $answers;
    }
}
