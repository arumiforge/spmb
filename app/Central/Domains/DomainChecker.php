<?php

declare(strict_types=1);

namespace App\Central\Domains;

use App\Central\Domains\Checks\CheckItem;
use App\Central\Domains\Checks\CheckResult;
use App\Central\Domains\Checks\CheckState;
use App\Central\Domains\Cloudflare\CloudflareClient;
use App\Central\Domains\Cloudflare\CloudflareConfig;
use App\Central\Domains\Cloudflare\CloudflareException;
use App\Central\Domains\Cloudflare\Zone;
use App\Central\Domains\Dns\DnsResolver;
use App\Central\Domains\Models\DomainCheck;
use App\Central\Models\Domain;
use App\Enums\DomainStatus;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Runs a domain's checklist (D-166, D-220): DNS resolves, zone in the Cloudflare account, DNS points to the
 * tunnel, tunnel ingress has the host, HTTPS answers and the host answers as this school. Stores the run in the
 * domain's history (the newest KEEP runs) and sets `domains.status` and `checked_at`.
 */
final readonly class DomainChecker
{
    public const int KEEP = 30;

    private const int TIMEOUT = 10;

    public function __construct(
        private CloudflareClient $client,
        private CloudflareConfig $config,
        private DnsResolver $dns,
        private DomainProof $proof,
    ) {}

    public function check(Domain $domain): DomainCheck
    {
        $results = $this->run($domain);
        $states = [];
        foreach ($results as $result) {
            $states[$result->item->value] = $result->state;
        }

        $failed = in_array(CheckState::Failed, $states, true);
        $essential = array_all(CheckItem::essential(), static fn (CheckItem $item): bool => ($states[$item->value] ?? null) === CheckState::Ok);
        $ok = $essential && ! $failed;
        $now = CarbonImmutable::now();

        return DB::connection('central')->transaction(function () use ($domain, $results, $ok, $now): DomainCheck {
            $check = DomainCheck::query()->create([
                'domain_id' => $domain->id,
                'results' => array_map(static fn (CheckResult $result): array => $result->toArray(), $results),
                'ok' => $ok,
                'checked_at' => $now,
            ]);

            $domain->forceFill(['status' => $ok ? DomainStatus::Ok : DomainStatus::Failed, 'checked_at' => $now])->save();

            $keep = $domain->checks()->limit(self::KEEP)->pluck('id')->all();
            DomainCheck::query()->where('domain_id', $domain->id)->whereNotIn('id', $keep)->delete();

            return $check;
        });
    }

    /**
     * @return list<CheckResult>
     */
    public function run(Domain $domain): array
    {
        $host = $domain->host;
        $configured = $this->config->configured();

        $resolves = $this->dns->lookup($host) !== []
            ? CheckResult::ok(CheckItem::Resolves)
            : CheckResult::failed(CheckItem::Resolves, Copy::get('hints.resolves'));

        $zone = null;
        if (! $configured) {
            $zoneResult = CheckResult::skipped(CheckItem::Zone, Copy::get('hints.cloudflareOff'));
        } else {
            try {
                $zone = $this->client->findZone($host);
                $zoneResult = $zone instanceof Zone
                    ? CheckResult::ok(CheckItem::Zone, $zone->name)
                    : CheckResult::failed(CheckItem::Zone, Copy::get('hints.zone'));
            } catch (CloudflareException $exception) {
                $zoneResult = CheckResult::failed(CheckItem::Zone, $exception->getMessage());
            }
        }

        $https = $resolves->state === CheckState::Ok
            ? $this->https($host)
            : CheckResult::skipped(CheckItem::Https, Copy::get('hints.afterResolves'));

        return [
            $resolves,
            $zoneResult,
            $this->dnsRecord($host, $configured, $zone),
            $this->ingress($host, $configured),
            $https,
            $https->state === CheckState::Ok
                ? $this->school($domain)
                : CheckResult::skipped(CheckItem::School, Copy::get('hints.afterHttps')),
        ];
    }

    private function dnsRecord(string $host, bool $configured, ?Zone $zone): CheckResult
    {
        $target = $this->config->tunnelTarget();

        if (! $configured || $target === null) {
            return CheckResult::skipped(CheckItem::Dns, Copy::get('hints.cloudflareOff'));
        }

        if (! $zone instanceof Zone) {
            return CheckResult::skipped(CheckItem::Dns, Copy::get('hints.afterZone'));
        }

        try {
            $records = $this->client->dnsRecords($zone, $host);
        } catch (CloudflareException $exception) {
            return CheckResult::failed(CheckItem::Dns, $exception->getMessage());
        }

        foreach ($records as $record) {
            if ($record->pointsTo($target)) {
                return $record->proxied
                    ? CheckResult::ok(CheckItem::Dns)
                    : CheckResult::failed(CheckItem::Dns, Copy::get('hints.dnsNotProxied'));
            }
        }

        return CheckResult::failed(CheckItem::Dns, Copy::get('hints.dns', ['target' => $target]));
    }

    private function ingress(string $host, bool $configured): CheckResult
    {
        if (! $configured) {
            return CheckResult::skipped(CheckItem::Ingress, Copy::get('hints.cloudflareOff'));
        }

        try {
            foreach ($this->client->ingress() as $rule) {
                if ($rule->hostname === $host) {
                    return CheckResult::ok(CheckItem::Ingress);
                }
            }
        } catch (CloudflareException $exception) {
            return CheckResult::failed(CheckItem::Ingress, $exception->getMessage());
        }

        return CheckResult::failed(CheckItem::Ingress, Copy::get('hints.ingress'));
    }

    private function https(string $host): CheckResult
    {
        $response = $this->get('https://'.$host.'/up');

        if (! $response instanceof Response) {
            return CheckResult::failed(CheckItem::Https, Copy::get('hints.httpsUnreachable'));
        }

        return $response->successful()
            ? CheckResult::ok(CheckItem::Https)
            : CheckResult::failed(CheckItem::Https, Copy::get('hints.httpsStatus', ['status' => $response->status()]));
    }

    private function school(Domain $domain): CheckResult
    {
        $response = $this->get('https://'.$domain->host.DomainProof::PATH);

        if (! $response instanceof Response) {
            return CheckResult::failed(CheckItem::School, Copy::get('hints.httpsUnreachable'));
        }

        if ($response->successful() && $this->proof->matches($domain->school, $response->json('proof'))) {
            return CheckResult::ok(CheckItem::School);
        }

        return CheckResult::failed(CheckItem::School, Copy::get($response->status() === 404 ? 'hints.schoolMissing' : 'hints.schoolOther'));
    }

    private function get(string $url): ?Response
    {
        try {
            return Http::connectTimeout(5)->timeout(self::TIMEOUT)->withoutRedirecting()->acceptJson()->get($url);
        } catch (ConnectionException) {
            return null;
        }
    }
}
