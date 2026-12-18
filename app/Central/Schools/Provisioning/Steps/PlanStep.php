<?php

declare(strict_types=1);

namespace App\Central\Schools\Provisioning\Steps;

use App\Central\Models\School;
use App\Central\Schools\Provisioning\Models\ProvisioningRun;
use App\Central\Schools\Provisioning\ProvisioningFailed;
use App\Central\Schools\Provisioning\ProvisioningStep;
use App\Platform\Plans\Models\Plan;

/**
 * The plan the wizard chose (`schools.plan_id`, D-185). No plan means the default limits. Subscriptions and trial
 * periods are stage R9.
 */
final readonly class PlanStep implements ProvisioningStep
{
    public function key(): string
    {
        return 'plan';
    }

    public function label(): string
    {
        return 'Paket';
    }

    public function run(School $school, ProvisioningRun $run): string
    {
        $planId = $run->option('plan_id');

        if ($planId === null) {
            return 'No plan chosen; the default limits apply.';
        }

        $plan = Plan::query()->find($planId);

        if (! $plan instanceof Plan) {
            throw new ProvisioningFailed('Paket yang dipilih sudah tidak ada. Pilih paket lain di halaman sekolah, lalu ulangi.');
        }

        $school->forceFill(['plan_id' => $plan->id])->save();

        return "Plan [{$plan->code}] set.";
    }
}
