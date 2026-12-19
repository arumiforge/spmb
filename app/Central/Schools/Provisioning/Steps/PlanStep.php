<?php

declare(strict_types=1);

namespace App\Central\Schools\Provisioning\Steps;

use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Subscriptions\BillingClock;
use App\Central\Billing\Subscriptions\BillingSettings;
use App\Central\Billing\Subscriptions\SubscriptionChanges;
use App\Central\Models\School;
use App\Central\Schools\Provisioning\Models\ProvisioningRun;
use App\Central\Schools\Provisioning\ProvisioningFailed;
use App\Central\Schools\Provisioning\ProvisioningStep;
use App\Platform\Plans\Models\Plan;

/**
 * The plan the wizard chose (`schools.plan_id`, D-185; no plan means the default limits) and the school's trial
 * (D-234): a school without a subscription starts one with status trial from today for
 * `platform.subscription.trial_days` days, through SubscriptionChanges::start. A retried run finds the subscription
 * and changes nothing. With `trial_days` 0 no trial starts; the Platform Admin starts the subscription by hand.
 */
final readonly class PlanStep implements ProvisioningStep
{
    public const string TRIAL_REASON = 'Masa coba';

    public function __construct(
        private SubscriptionChanges $changes,
        private BillingSettings $settings,
        private BillingClock $clock,
    ) {}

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
        $plan = null;

        if ($planId !== null) {
            $plan = Plan::query()->find($planId);

            if (! $plan instanceof Plan) {
                throw new ProvisioningFailed('Paket yang dipilih sudah tidak ada. Pilih paket lain di halaman sekolah, lalu ulangi.');
            }

            $school->forceFill(['plan_id' => $plan->id])->save();
        }

        $line = $plan instanceof Plan ? "Plan [{$plan->code}] set." : 'No plan chosen; the default limits apply.';

        return $line.' '.$this->trial($school, $plan);
    }

    private function trial(School $school, ?Plan $plan): string
    {
        if (Subscription::query()->where('school_id', $school->id)->exists()) {
            return 'Subscription already exists; unchanged.';
        }

        $days = $this->settings->trialDays();

        if ($days < 1) {
            return 'Trial days is 0: no trial started.';
        }

        $today = $this->clock->today($school);
        $subscription = $this->changes->start($school, $plan, SubscriptionStatus::Trial, $today, $today->addDays($days - 1), self::TRIAL_REASON);

        return sprintf('Trial until %s.', $subscription->ends_on->toDateString());
    }
}
