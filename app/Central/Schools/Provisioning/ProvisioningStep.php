<?php

declare(strict_types=1);

namespace App\Central\Schools\Provisioning;

use App\Central\Models\School;
use App\Central\Schools\Provisioning\Models\ProvisioningRun;

/**
 * One step of provisioning a school (D-219), listed in ProvisioningSteps. A step must be idempotent: after a failure
 * the run is retried from the failed step, which runs again from its start. It returns its log line (English, for
 * the Platform Admin; never a password or other secret) and throws on failure — ProvisioningFailed with a plain
 * reason, anything else is shortened by the Provisioner.
 */
interface ProvisioningStep
{
    /** Stable key stored in `provisioning_steps.key` (lower case, at most 40 characters). */
    public function key(): string;

    /** Short title shown in the log (Indonesian, for the Platform Admin). */
    public function label(): string;

    /**
     * @throws ProvisioningFailed
     */
    public function run(School $school, ProvisioningRun $run): string;
}
