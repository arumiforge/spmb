<?php

declare(strict_types=1);

namespace App\Central\Domains;

use App\Central\Domains\Cloudflare\CloudflareClient;
use App\Central\Domains\Cloudflare\CloudflareConfig;
use App\Central\Domains\Cloudflare\CloudflareException;
use App\Central\Models\Domain;
use App\Tenancy\DomainSchoolFinder;

/**
 * Points a school's domain at the app through Cloudflare (D-166, D-220): a tunnel ingress rule for the host and a
 * proxied CNAME to the tunnel, both idempotent. Without a Cloudflare token, account and tunnel it changes nothing
 * and says the DNS must be set by hand. Used by the "Hubungkan" button and the provisioning step "Domain dan DNS".
 */
final readonly class DomainConnector
{
    public function __construct(
        private CloudflareClient $client,
        private CloudflareConfig $config,
        private DomainSchoolFinder $finder,
    ) {}

    /**
     * Returns one plain log line for the screen or the provisioning log.
     *
     * @throws CloudflareException when Cloudflare refuses or the zone is not in the account
     */
    public function connect(Domain $domain): string
    {
        $host = $domain->host;
        $target = $this->config->tunnelTarget();

        if (! $this->config->configured() || $target === null) {
            return Copy::get('connector.manual', ['host' => $host]);
        }

        $zone = $this->client->findZone($host)
            ?? throw new CloudflareException(Copy::get('errors.zoneMissing', ['host' => $host]));

        // The service first: nothing is written when the app's service cannot be found.
        $service = $this->service();
        $ingress = $this->client->ensureIngress($host, $service);
        $dns = $this->client->ensureCname($zone, $host, $target);

        return Copy::get('connector.done', [
            'host' => $host,
            'dns' => Copy::get('connector.actions.'.$dns),
            'ingress' => Copy::get('connector.actions.'.$ingress),
        ]);
    }

    /**
     * The tunnel service of the app: `services.cloudflare.origin`, else the service of the central host's rule.
     */
    private function service(): string
    {
        $origin = $this->config->origin();
        if ($origin !== null) {
            return $origin;
        }

        foreach ($this->client->ingress() as $rule) {
            if ($rule->hostname !== null && $this->finder->isCentralHost($rule->hostname)) {
                return $rule->service;
            }
        }

        throw new CloudflareException(Copy::get('errors.noOrigin'));
    }
}
