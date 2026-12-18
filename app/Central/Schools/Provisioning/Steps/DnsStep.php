<?php

declare(strict_types=1);

namespace App\Central\Schools\Provisioning\Steps;

use App\Central\Domains\Cloudflare\CloudflareException;
use App\Central\Domains\DomainConnector;
use App\Central\Models\Domain;
use App\Central\Models\School;
use App\Central\Schools\Provisioning\Models\ProvisioningRun;
use App\Central\Schools\Provisioning\ProvisioningFailed;
use App\Central\Schools\Provisioning\ProvisioningStep;

/**
 * Points every domain of the school at the app through Cloudflare (D-166, D-220). Without a Cloudflare token,
 * account and tunnel the connector changes nothing and logs that the DNS must be set by hand. Idempotent: the
 * connector only adds what is missing.
 */
final readonly class DnsStep implements ProvisioningStep
{
    public function __construct(private DomainConnector $connector) {}

    public function key(): string
    {
        return 'dns';
    }

    public function label(): string
    {
        return 'Domain dan DNS';
    }

    public function run(School $school, ProvisioningRun $run): string
    {
        $lines = [];

        foreach ($school->domains()->orderByDesc('is_primary')->orderBy('host')->get() as $domain) {
            assert($domain instanceof Domain);

            try {
                $lines[] = $this->connector->connect($domain);
            } catch (CloudflareException $exception) {
                throw new ProvisioningFailed($exception->getMessage(), previous: $exception);
            }
        }

        return $lines === [] ? 'No domain to connect.' : implode(' ', $lines);
    }
}
