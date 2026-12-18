<?php

declare(strict_types=1);

namespace App\Central\Domains\Cloudflare;

use App\Central\Domains\Copy;
use App\Central\Models\Domain;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;

/**
 * Cloudflare API v4 client for the domain automation (D-166, D-220). The token is sent as a bearer header and never
 * written to a log, a message or an exception; failures become a CloudflareException with a plain message.
 * Needs a token limited to "Zone: Read, DNS: Edit" and "Account: Cloudflare Tunnel: Edit" of one account.
 */
final readonly class HttpCloudflareClient implements CloudflareClient
{
    public const string BASE_URL = 'https://api.cloudflare.com/client/v4';

    public function __construct(
        private HttpFactory $http,
        private CloudflareConfig $config,
    ) {}

    public function findZone(string $host): ?Zone
    {
        $labels = explode('.', Domain::normalizeHost($host));

        // Longest name first: `spmb.sekolah.sch.id` may be its own zone, or part of `sekolah.sch.id`.
        for ($i = 0; $i <= count($labels) - 2; $i++) {
            $name = implode('.', array_slice($labels, $i));
            $result = $this->get('/zones', ['name' => $name, 'account.id' => $this->config->accountId()]);

            foreach ($this->list($result) as $zone) {
                if (is_string($zone['id'] ?? null) && is_string($zone['name'] ?? null)) {
                    return new Zone($zone['id'], $zone['name']);
                }
            }
        }

        return null;
    }

    public function dnsRecords(Zone $zone, string $host): array
    {
        $result = $this->get('/zones/'.rawurlencode($zone->id).'/dns_records', [
            'name' => Domain::normalizeHost($host),
            'per_page' => 100,
        ]);

        $records = [];
        foreach ($this->list($result) as $record) {
            $records[] = new DnsRecord(
                is_string($record['id'] ?? null) ? $record['id'] : '',
                is_string($record['type'] ?? null) ? $record['type'] : '',
                is_string($record['name'] ?? null) ? $record['name'] : '',
                is_string($record['content'] ?? null) ? $record['content'] : '',
                ($record['proxied'] ?? false) === true,
            );
        }

        return $records;
    }

    public function ensureCname(Zone $zone, string $host, string $target): string
    {
        $host = Domain::normalizeHost($host);
        $records = $this->dnsRecords($zone, $host);
        $base = '/zones/'.rawurlencode($zone->id).'/dns_records';

        foreach ($records as $record) {
            if ($record->type !== 'CNAME') {
                throw new CloudflareException(Copy::get('errors.recordInTheWay', ['host' => $host, 'type' => $record->type]));
            }
        }

        $body = ['type' => 'CNAME', 'name' => $host, 'content' => $target, 'proxied' => true, 'ttl' => 1];

        foreach ($records as $record) {
            if ($record->pointsTo($target) && $record->proxied) {
                return 'unchanged';
            }

            $this->send('patch', $base.'/'.rawurlencode($record->id), $body);

            return 'updated';
        }

        $this->send('post', $base, [...$body, 'comment' => 'SPMB']);

        return 'created';
    }

    public function ingress(): array
    {
        return IngressEditor::rules($this->ingressConfig()['ingress']);
    }

    public function ensureIngress(string $host, string $service): string
    {
        $config = $this->ingressConfig();
        [$rules, $action] = IngressEditor::withRule($config['ingress'], $host, $service);

        if ($action !== 'unchanged') {
            $config['ingress'] = $rules;
            $this->send('put', $this->tunnelPath(), ['config' => $config]);
        }

        return $action;
    }

    /**
     * The tunnel's remote configuration. A tunnel managed by a local config file has none and cannot be changed
     * through the API.
     *
     * @return array<string, mixed>&array{ingress: list<array<string, mixed>>}
     */
    private function ingressConfig(): array
    {
        $result = $this->get($this->tunnelPath());
        $config = is_array($result) ? ($result['config'] ?? null) : null;

        if (! is_array($config)) {
            throw new CloudflareException(Copy::get('errors.tunnelLocal'));
        }

        /** @var array<string, mixed> $config */
        $ingress = [];
        foreach (is_array($config['ingress'] ?? null) ? $config['ingress'] : [] as $rule) {
            if (is_array($rule)) {
                /** @var array<string, mixed> $rule */
                $ingress[] = $rule;
            }
        }

        $config['ingress'] = $ingress;

        return $config;
    }

    private function tunnelPath(): string
    {
        return '/accounts/'.rawurlencode($this->config->accountId()).'/cfd_tunnel/'.rawurlencode($this->config->tunnelId()).'/configurations';
    }

    /**
     * @param  array<string, string|int>  $query
     */
    private function get(string $path, array $query = []): mixed
    {
        return $this->call(fn (PendingRequest $request): Response => $request->get($path, $query));
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function send(string $method, string $path, array $body): mixed
    {
        return $this->call(fn (PendingRequest $request): Response => $request->send(mb_strtoupper($method), $path, ['json' => $body]));
    }

    /**
     * @param  callable(PendingRequest): Response  $call
     */
    private function call(callable $call): mixed
    {
        if (! $this->config->configured()) {
            throw new CloudflareException(Copy::get('errors.notConfigured'));
        }

        $request = $this->http->baseUrl(self::BASE_URL)
            ->withToken($this->config->token())
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout($this->config->timeout());

        try {
            $response = $call($request);
        } catch (ConnectionException) {
            throw new CloudflareException(Copy::get('errors.unreachable'));
        }

        $json = $response->json();
        $success = is_array($json) && ($json['success'] ?? false) === true;

        if ($response->status() === 401 || $response->status() === 403) {
            throw new CloudflareException(Copy::get('errors.forbidden'));
        }

        if (! $response->successful() || ! $success) {
            throw new CloudflareException(Copy::get('errors.refused', ['reason' => $this->reason($json, $response->status())]));
        }

        return $json['result'] ?? null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function list(mixed $result): array
    {
        $items = [];
        foreach (is_array($result) ? $result : [] as $item) {
            if (is_array($item)) {
                /** @var array<string, mixed> $item */
                $items[] = $item;
            }
        }

        return $items;
    }

    private function reason(mixed $json, int $status): string
    {
        $errors = is_array($json) && is_array($json['errors'] ?? null) ? $json['errors'] : [];
        $first = $errors[0] ?? null;
        $message = is_array($first) && is_string($first['message'] ?? null) ? $first['message'] : null;

        return mb_substr($message ?? 'HTTP '.$status, 0, 200);
    }
}
