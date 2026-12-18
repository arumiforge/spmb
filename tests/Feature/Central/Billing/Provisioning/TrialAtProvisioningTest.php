<?php

declare(strict_types=1);

use App\Central\Billing\Enums\SubscriptionEventType;
use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Models\SubscriptionEvent;
use App\Central\Billing\Subscriptions\SubscriptionChanges;
use App\Central\Models\School;
use App\Central\Schools\Provisioning\Models\ProvisioningRun;
use App\Central\Schools\Provisioning\Steps\PlanStep;
use App\Enums\SchoolStatus;
use App\Platform\Settings\Contracts\PlatformSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Tests\Support\BillingFixtures;

/**
 * The trial at provisioning (D-234): the `plan` step starts a trial subscription from today for
 * `platform.subscription.trial_days` days with the chosen plan (or none), once; a retried run changes nothing.
 */
beforeEach(function (): void {
    $this->school = school('a', false);
    $this->school->forceFill(['status' => SchoolStatus::Provisioning])->save();
    Date::setTestNow(CarbonImmutable::parse('2027-02-01 09:00', 'Asia/Jakarta'));
});

afterEach(function (): void {
    Date::setTestNow();
    School::forgetCurrent();
});

it('starts a trial once with the chosen plan and the configured days', function (): void {
    resolve(PlatformSettings::class)->set('platform.subscription.trial_days', 14);
    $plan = BillingFixtures::plan();
    $run = new ProvisioningRun()->forceFill(['options' => ['plan_id' => $plan->id]]);

    $line = resolve(PlanStep::class)->run($this->school, $run);
    $again = resolve(PlanStep::class)->run($this->school, $run);

    $subscription = Subscription::query()->where('school_id', $this->school->id)->sole();

    expect($subscription->status)->toBe(SubscriptionStatus::Trial)
        ->and($subscription->plan_id)->toBe($plan->id)
        ->and($subscription->starts_on->toDateString())->toBe('2027-02-01')
        ->and($subscription->ends_on->toDateString())->toBe('2027-02-14')
        ->and($line)->toBe("Plan [{$plan->code}] set. Trial until 2027-02-14.")
        ->and($again)->toBe("Plan [{$plan->code}] set. Subscription already exists; unchanged.")
        ->and($this->school->fresh()?->status)->toBe(SchoolStatus::Provisioning)
        ->and($this->school->fresh()?->plan_id)->toBe($plan->id);

    $events = SubscriptionEvent::query()->where('subscription_id', $subscription->id)->get();

    expect($events)->toHaveCount(1)
        ->and($events->first()?->type)->toBe(SubscriptionEventType::Started)
        ->and($events->first()?->reason)->toBe(PlanStep::TRIAL_REASON);
});

it('starts a trial without a plan using the default trial length', function (): void {
    resolve(PlanStep::class)->run($this->school, new ProvisioningRun()->forceFill(['options' => []]));

    $subscription = Subscription::query()->where('school_id', $this->school->id)->sole();

    expect($subscription->plan_id)->toBeNull()
        ->and($subscription->ends_on->toDateString())->toBe('2027-03-02');
});

it('leaves an existing subscription alone and starts no trial when the trial length is zero', function (): void {
    $other = school('b', false);
    $other->forceFill(['status' => SchoolStatus::Provisioning])->save();
    $existing = resolve(SubscriptionChanges::class)->start($this->school, null, SubscriptionStatus::Active, CarbonImmutable::parse('2027-01-01'), CarbonImmutable::parse('2027-12-31'));
    resolve(PlatformSettings::class)->set('platform.subscription.trial_days', 0);

    $kept = resolve(PlanStep::class)->run($this->school, new ProvisioningRun()->forceFill(['options' => []]));
    $none = resolve(PlanStep::class)->run($other, new ProvisioningRun()->forceFill(['options' => []]));

    expect($kept)->toEndWith('Subscription already exists; unchanged.')
        ->and($existing->fresh()?->status)->toBe(SubscriptionStatus::Active)
        ->and($none)->toEndWith('Trial days is 0: no trial started.')
        ->and(Subscription::query()->where('school_id', $other->id)->exists())->toBeFalse();
});
