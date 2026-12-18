<?php

declare(strict_types=1);

use App\Central\Billing\Enums\SubscriptionEventType;
use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Models\SubscriptionEvent;
use App\Central\Billing\Subscriptions\SubscriptionChanges;
use App\Enums\SchoolStatus;
use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Audit\Contracts\AuditActorResolver;
use App\Platform\Audit\Models\CentralAuditLog;
use App\Platform\Plans\Models\Plan;
use App\Platform\Plans\PlanLimits;
use App\Platform\Plans\PlanPeriod;
use Carbon\CarbonImmutable;

/**
 * SubscriptionChanges (D-230): every change keeps a history line with reason and actor, a central audit row naming
 * the school, `schools.plan_id` equal to the subscription's plan and `schools.status` following the status.
 */
function billingPlan(string $code = 'dasar', PlanPeriod $period = PlanPeriod::Yearly): Plan
{
    return Plan::query()->create(['code' => $code, 'name' => 'Paket '.ucfirst($code), 'price' => '1200000', 'period' => $period, 'active' => true]);
}

it('starts a subscription once, with a history line and the plan on the school', function (): void {
    $school = school('a', makeCurrent: false);
    $plan = billingPlan();
    $changes = resolve(SubscriptionChanges::class);
    $today = CarbonImmutable::parse('2027-02-01');

    $subscription = $changes->start($school, $plan, SubscriptionStatus::Trial, $today, $today->addDays(29), 'Masa coba');
    $again = $changes->start($school, $plan, SubscriptionStatus::Active, $today, $today->addYear());

    expect($again->id)->toBe($subscription->id)
        ->and($subscription->status)->toBe(SubscriptionStatus::Trial)
        ->and($subscription->ends_on->toDateString())->toBe('2027-03-02')
        ->and($school->fresh()?->plan_id)->toBe($plan->id)
        ->and(SubscriptionEvent::query()->where('subscription_id', $subscription->id)->pluck('type')->all())
        ->toBe([SubscriptionEventType::Started]);

    $audit = CentralAuditLog::query()->where('auditable_type', $subscription->getMorphClass())->where('auditable_id', $subscription->id)->first();
    expect($audit?->school_id)->toBe($school->id);
});

it('moves the school status with the subscription and back on an extension', function (): void {
    $school = school('a', makeCurrent: false);
    $changes = resolve(SubscriptionChanges::class);
    $today = CarbonImmutable::parse('2027-02-01');
    $subscription = $changes->start($school, billingPlan(), SubscriptionStatus::Active, $today->subYear(), $today->subDays(60));

    $changes->transition($subscription, SubscriptionStatus::Grace, 'Masa berlaku habis', $today->subDays(59));
    expect($school->fresh()?->status)->toBe(SchoolStatus::Active);

    $changes->transition($subscription, SubscriptionStatus::Suspended, 'Tidak dibayar', $today);
    expect($school->fresh()?->status)->toBe(SchoolStatus::Suspended);

    $to = resolve(AuditActorResolver::class)->actingAs(
        AuditActor::platformUser(7, 'Admin'),
        fn (): CarbonImmutable => $changes->extendByPeriod($subscription, 'Pembayaran diterima', $today),
    );

    expect($to->toDateString())->toBe('2028-01-31')
        ->and($subscription->fresh()?->status)->toBe(SubscriptionStatus::Active)
        ->and($subscription->fresh()?->status_since->toDateString())->toBe('2027-02-01')
        ->and($school->fresh()?->status)->toBe(SchoolStatus::Active);

    $last = SubscriptionEvent::query()->where('subscription_id', $subscription->id)->orderByDesc('id')->first();
    $extended = SubscriptionEvent::query()->where('subscription_id', $subscription->id)->where('type', SubscriptionEventType::Extended)->first();

    expect($last?->to_status)->toBe(SubscriptionStatus::Active)
        ->and($last?->actor)->toBe('platform_user:7')
        ->and($extended?->to_ends_on?->toDateString())->toBe('2028-01-31')
        ->and($extended?->reason)->toBe('Pembayaran diterima');
});

it('leaves a school that is still provisioning alone', function (): void {
    $school = school('a', makeCurrent: false);
    $school->forceFill(['status' => SchoolStatus::Provisioning])->save();
    $changes = resolve(SubscriptionChanges::class);
    $today = CarbonImmutable::parse('2027-02-01');

    $subscription = $changes->start($school, null, SubscriptionStatus::Trial, $today, $today->addDays(30));
    $changes->transition($subscription, SubscriptionStatus::Suspended, 'Uji', $today);

    expect($school->fresh()?->status)->toBe(SchoolStatus::Provisioning);
});

it('reads the plan limits from the subscription', function (): void {
    $school = school('a');
    $plan = billingPlan('besar');
    $plan->setLimit('plan.staff_accounts', 3);
    $today = CarbonImmutable::parse('2027-02-01');

    resolve(SubscriptionChanges::class)->start($school, $plan, SubscriptionStatus::Active, $today, $today->addYear());

    expect(resolve(PlanLimits::class)->limit('plan.staff_accounts'))->toBe(3);
    expect(Subscription::query()->count())->toBe(1);
});
