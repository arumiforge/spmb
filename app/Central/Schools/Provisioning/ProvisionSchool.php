<?php

declare(strict_types=1);

namespace App\Central\Schools\Provisioning;

use App\Central\Schools\Provisioning\Models\ProvisioningRun;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\InteractsWithQueue;
use Spatie\Multitenancy\Jobs\NotTenantAware;

/**
 * Runs a provisioning run from its first step that is not done (D-219), on the `provisioning` queue. Not tenant
 * aware: it starts on the central side and each step makes the school current only as long as it needs. Failures
 * are recorded on the run by the Provisioner, so the job itself does not fail or retry.
 */
#[Timeout(900)]
#[Tries(1)]
final class ProvisionSchool implements NotTenantAware, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public const string QUEUE = 'provisioning';

    public function __construct(public readonly int $runId)
    {
        $this->onQueue(self::QUEUE);
    }

    public function handle(Provisioner $provisioner): void
    {
        $run = ProvisioningRun::query()->find($this->runId);

        if ($run instanceof ProvisioningRun) {
            $provisioner->run($run);
        }
    }
}
