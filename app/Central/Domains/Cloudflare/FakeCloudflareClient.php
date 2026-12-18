<?php

declare(strict_types=1);

namespace App\Central\Domains\Cloudflare;

use App\Central\Domains\Copy;
use App\Central\Models\Domain;

/**
 * In-memory Cloudflare for tests and local browser tests (D-220). Seed it with addZone(), addRecord() and
 * setIngress(); failNext() makes the next call throw. Without seeded zones it is lenient: every host belongs to a
 * zone named after its last two labels, so a browser test can connect any domain.
 */
final class FakeCloudflareClient implements CloudflareClient
{
    /** @var array<string, Zone> zone name => zone */
    private array $zones = [];

    /** @var array<string, list<DnsRecord>> zone id => records */
    private array $records = [];

    /** @var list<array<string, mixed>> */
    private array $ingress = [['service' => IngressEditor::CATCH_ALL]];

    private ?string $failure = null;

    private int $writes = 0;

    public function addZone(string $name): Zone
    {
        $name = Domain::normalizeHost($name);

        return $this->zones[$name] ??= new Zone('zone-'.md5($name), $name);
    }

    public function addRecord(string $zoneName, string $type, string $host, string $content, bool $proxied = true): DnsRecord
    {
        $zone = $this->addZone($zoneName);
        $record = new DnsRecord('rec-'.md5($type.$host.$content), $type, Domain::normalizeHost($host), $content, $proxied);
        $this->records[$zone->id][] = $record;

        return $record;
    }

    /**
     * @param  list<array<string, mixed>>  $rules  raw ingress rules as the API returns them
     */
    public function setIngress(array $rules): void
    {
        $this->ingress = $rules;
    }

    public function failNext(string $message = 'Cloudflare tidak bisa dihubungi.'): void
    {
        $this->failure = $message;
    }

    /**
     * Number of changes written (records created or changed, ingress saved).
     */
    public function writes(): int
    {
        return $this->writes;
    }

    public function findZone(string $host): ?Zone
    {
        $this->maybeFail();
        $host = Domain::normalizeHost($host);

        if ($this->zones === []) {
            return new Zone('zone-'.md5($this->lastTwoLabels($host)), $this->lastTwoLabels($host));
        }

        $best = null;
        foreach ($this->zones as $name => $zone) {
            if (($host === $name || str_ends_with($host, '.'.$name)) && ($best === null || mb_strlen($name) > mb_strlen($best->name))) {
                $best = $zone;
            }
        }

        return $best;
    }

    public function dnsRecords(Zone $zone, string $host): array
    {
        $this->maybeFail();
        $host = Domain::normalizeHost($host);

        return array_values(array_filter(
            $this->records[$zone->id] ?? [],
            static fn (DnsRecord $record): bool => $record->name === $host,
        ));
    }

    public function ensureCname(Zone $zone, string $host, string $target): string
    {
        $host = Domain::normalizeHost($host);
        $existing = $this->dnsRecords($zone, $host);

        foreach ($existing as $record) {
            if ($record->type !== 'CNAME') {
                throw new CloudflareException(Copy::get('errors.recordInTheWay', ['host' => $host, 'type' => $record->type]));
            }
        }

        $others = array_values(array_filter(
            $this->records[$zone->id] ?? [],
            static fn (DnsRecord $record): bool => $record->name !== $host,
        ));
        $record = new DnsRecord('rec-'.md5('CNAME'.$host), 'CNAME', $host, $target, true);

        if ($existing === []) {
            $this->records[$zone->id] = [...$others, $record];
            $this->writes++;

            return 'created';
        }

        if ($existing[0]->pointsTo($target) && $existing[0]->proxied) {
            return 'unchanged';
        }

        $this->records[$zone->id] = [...$others, $record];
        $this->writes++;

        return 'updated';
    }

    public function ingress(): array
    {
        $this->maybeFail();

        return IngressEditor::rules($this->ingress);
    }

    public function ensureIngress(string $host, string $service): string
    {
        $this->maybeFail();
        [$rules, $action] = IngressEditor::withRule($this->ingress, $host, $service);

        if ($action !== 'unchanged') {
            $this->ingress = $rules;
            $this->writes++;
        }

        return $action;
    }

    private function maybeFail(): void
    {
        if ($this->failure !== null) {
            $message = $this->failure;
            $this->failure = null;

            throw new CloudflareException($message);
        }
    }

    private function lastTwoLabels(string $host): string
    {
        return implode('.', array_slice(explode('.', $host), -2));
    }
}
