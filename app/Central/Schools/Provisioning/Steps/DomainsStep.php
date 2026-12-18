<?php

declare(strict_types=1);

namespace App\Central\Schools\Provisioning\Steps;

use App\Central\Models\Domain;
use App\Central\Models\School;
use App\Central\Schools\Provisioning\Models\ProvisioningRun;
use App\Central\Schools\Provisioning\ProvisioningFailed;
use App\Central\Schools\Provisioning\ProvisioningStep;

/**
 * The school's host names (D-166): the first is primary. New domains start `pending` until their status check.
 * A host this school already has is kept; a host another school took in the meantime stops the run.
 */
final readonly class DomainsStep implements ProvisioningStep
{
    public function key(): string
    {
        return 'domains';
    }

    public function label(): string
    {
        return 'Domain';
    }

    public function run(School $school, ProvisioningRun $run): string
    {
        $hosts = $run->hosts();

        if ($hosts === []) {
            return 'No domain given.';
        }

        $added = 0;

        foreach ($hosts as $index => $host) {
            $domain = Domain::query()->where('host', $host)->first();

            if ($domain instanceof Domain) {
                if ($domain->school_id !== $school->id) {
                    throw new ProvisioningFailed("Domain {$host} sudah dipakai sekolah lain. Hapus atau ganti domain itu, lalu ulangi.");
                }

                continue;
            }

            $school->domains()->create(['host' => $host, 'is_primary' => $index === 0 && ! $school->domains()->where('is_primary', true)->exists()]);
            $added++;
        }

        return "Domains: {$added} added, ".(count($hosts) - $added).' already there ('.implode(', ', $hosts).').';
    }
}
