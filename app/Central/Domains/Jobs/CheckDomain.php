<?php

declare(strict_types=1);

namespace App\Central\Domains\Jobs;

use App\Central\Domains\DomainChecker;
use App\Central\Models\Domain;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Spatie\Multitenancy\Jobs\NotTenantAware;

/**
 * Runs one domain's checklist on the `maintenance` queue (D-220). Central work: it carries no school.
 */
#[Timeout(120)]
#[Tries(1)]
final class CheckDomain implements NotTenantAware, ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $domainId)
    {
        $this->onQueue('maintenance');
    }

    public function handle(DomainChecker $checker): void
    {
        $domain = Domain::query()->with('school')->find($this->domainId);

        if ($domain instanceof Domain) {
            $checker->check($domain);
        }
    }
}
