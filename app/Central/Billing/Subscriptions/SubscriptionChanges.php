<?php

declare(strict_types=1);

namespace App\Central\Billing\Subscriptions;

use App\Central\Billing\Enums\SubscriptionEventType;
use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Events\SubscriptionStatusChanged;
use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Models\SubscriptionEvent;
use App\Central\Models\School;
use App\Central\Schools\SchoolChanges;
use App\Enums\SchoolStatus;
use App\Platform\Audit\Contracts\AuditActorResolver;
use App\Platform\Plans\Models\Plan;
use App\Platform\Plans\PlanLimits;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The only writer of subscriptions (D-230). Every change writes a SubscriptionEvent (history with reason and actor),
 * the model's central audit row, keeps `schools.plan_id` equal to the subscription's plan and `schools.status`
 * following the subscription status (SubscriptionStatus::schoolStatus(); a school still provisioning is left alone),
 * and flushes the current PlanLimits.
 *
 * Dates are calendar days in the school's time zone; callers pass "today" from SchoolClock/the tick.
 */
final readonly class SubscriptionChanges
{
    public function __construct(
        private AuditActorResolver $actors,
        private SchoolChanges $schools,
        private PlanLimits $limits,
    ) {}

    /**
     * Starts the school's subscription; returns the existing one unchanged when the school already has one
     * (idempotent, for the provisioning step).
     */
    public function start(
        School $school,
        ?Plan $plan,
        SubscriptionStatus $status,
        CarbonImmutable $startsOn,
        CarbonImmutable $endsOn,
        ?string $reason = null,
    ): Subscription {
        if (! $status->isCurrent()) {
            throw new InvalidArgumentException('A subscription starts as trial or active.');
        }

        return DB::connection('central')->transaction(function () use ($school, $plan, $status, $startsOn, $endsOn, $reason): Subscription {
            $existing = Subscription::query()->where('school_id', $school->id)->lockForUpdate()->first();

            if ($existing instanceof Subscription) {
                return $existing;
            }

            $subscription = Subscription::query()->create([
                'school_id' => $school->id,
                'plan_id' => $plan?->id,
                'status' => $status,
                'starts_on' => $startsOn->toDateString(),
                'ends_on' => $endsOn->toDateString(),
                'status_since' => $startsOn->toDateString(),
            ]);

            $this->record($subscription, SubscriptionEventType::Started, $reason, [
                'to_status' => $status,
                'to_ends_on' => $endsOn,
                'to_plan_id' => $plan?->id,
            ]);
            $this->syncSchool($subscription);

            return $subscription;
        });
    }

    /**
     * Moves the last paid day to `$to`. With `$activate` (a confirmed payment, a manual extension) a subscription
     * that is not current becomes active again from `$today` and its hold ends. With `$endsTrial` (a confirmed
     * payment) a trial becomes active from `$today` too: the school has paid. A manual extension keeps a trial a
     * trial, so a Platform Admin can lengthen it (D-231).
     *
     * @param  array<string, mixed>  $details  non-secret details for the history (payment id, receipt number, …)
     */
    public function extend(
        Subscription $subscription,
        CarbonImmutable $to,
        string $reason,
        CarbonImmutable $today,
        bool $activate = true,
        array $details = [],
        bool $endsTrial = false,
    ): void {
        DB::connection('central')->transaction(function () use ($subscription, $to, $reason, $today, $activate, $details, $endsTrial): void {
            $from = $subscription->ends_on;
            $subscription->ends_on = $to;
            $subscription->save();

            $this->record($subscription, SubscriptionEventType::Extended, $reason, [
                'from_ends_on' => $from,
                'to_ends_on' => $to,
                'details' => $details,
            ]);

            $lapsed = ! $subscription->status->isCurrent();
            $inTrial = $endsTrial && $subscription->status === SubscriptionStatus::Trial;

            if ($activate && ($lapsed || $inTrial) && $to->greaterThanOrEqualTo($today)) {
                $this->transition($subscription, SubscriptionStatus::Active, $reason, $today);
            }
        });
    }

    /**
     * Extends by one period of the subscription's plan, counted from its current last day (or from yesterday when
     * it already lapsed, so the school gets a full period from today), for a confirmed payment: a lapsed subscription
     * or a trial becomes active. Returns the new last day.
     *
     * @param  array<string, mixed>  $details
     */
    public function extendByPeriod(Subscription $subscription, string $reason, CarbonImmutable $today, array $details = []): CarbonImmutable
    {
        $plan = $subscription->plan;

        if (! $plan instanceof Plan) {
            throw new InvalidArgumentException('The subscription has no plan to take a period from.');
        }

        $base = $subscription->ends_on->lessThan($today) ? $today->subDay() : $subscription->ends_on;
        $to = $plan->period->advance($base);
        $this->extend($subscription, $to, $reason, $today, activate: true, details: $details, endsTrial: true);

        return $to;
    }

    public function changePlan(Subscription $subscription, Plan $plan, string $reason): void
    {
        if ($subscription->plan_id === $plan->id) {
            return;
        }

        DB::connection('central')->transaction(function () use ($subscription, $plan, $reason): void {
            $from = $subscription->plan_id;
            $subscription->plan_id = $plan->id;
            $subscription->save();
            $subscription->setRelation('plan', $plan);

            $this->record($subscription, SubscriptionEventType::PlanChanged, $reason, [
                'from_plan_id' => $from,
                'to_plan_id' => $plan->id,
            ]);
            $this->syncSchool($subscription);
        });
    }

    /**
     * Moves the subscription to `$to` from `$on` (lifecycle tick or a Platform Admin action). Ends a hold. Nothing
     * happens when it already has that status.
     *
     * @param  array<string, mixed>  $details
     */
    public function transition(Subscription $subscription, SubscriptionStatus $to, string $reason, CarbonImmutable $on, array $details = []): void
    {
        $from = $subscription->status;

        if ($from === $to) {
            return;
        }

        DB::connection('central')->transaction(function () use ($subscription, $from, $to, $reason, $on, $details): void {
            $subscription->status = $to;
            $subscription->status_since = $on;
            $subscription->held_since = null;
            $subscription->hold_reason = null;
            $subscription->save();

            $this->record($subscription, SubscriptionEventType::StatusChanged, $reason, [
                'from_status' => $from,
                'to_status' => $to,
                'details' => $details,
            ]);
            $this->syncSchool($subscription);
            event(new SubscriptionStatusChanged($subscription, $from, $to, $reason));
        });
    }

    /**
     * Whether a Platform Admin may move the subscription to `$to` by hand (D-232).
     */
    public static function allowsManual(Subscription $subscription, SubscriptionStatus $to): bool
    {
        return in_array($subscription->status, $to->manualSources(), true);
    }

    /**
     * Starts the open-wave hold (D-168): the lifecycle does not move past grace while it lasts.
     */
    public function hold(Subscription $subscription, string $reason, CarbonImmutable $on): void
    {
        if ($subscription->held_since !== null) {
            return;
        }

        $subscription->held_since = $on;
        $subscription->hold_reason = $reason;
        $subscription->save();

        $this->record($subscription, SubscriptionEventType::Held, $reason, []);
    }

    public function releaseHold(Subscription $subscription, string $reason): void
    {
        if ($subscription->held_since === null) {
            return;
        }

        $subscription->held_since = null;
        $subscription->hold_reason = null;
        $subscription->save();

        $this->record($subscription, SubscriptionEventType::HoldReleased, $reason, []);
    }

    /**
     * Stamps the last daily tick (D-231). `ticked_at` is bookkeeping, left out of the audit and the history.
     */
    public function markTicked(Subscription $subscription, CarbonImmutable $at): void
    {
        $subscription->ticked_at = $at;
        $subscription->saveQuietly();
    }

    /**
     * @param  array{from_status?: SubscriptionStatus|null, to_status?: SubscriptionStatus|null, from_ends_on?: CarbonImmutable|null, to_ends_on?: CarbonImmutable|null, from_plan_id?: string|null, to_plan_id?: string|null, details?: array<string, mixed>}  $data
     */
    private function record(Subscription $subscription, SubscriptionEventType $type, ?string $reason, array $data): void
    {
        $actor = $this->actors->current();
        $details = $data['details'] ?? [];

        SubscriptionEvent::query()->create([
            'subscription_id' => $subscription->id,
            'school_id' => $subscription->school_id,
            'type' => $type,
            'from_status' => $data['from_status'] ?? null,
            'to_status' => $data['to_status'] ?? null,
            'from_ends_on' => ($data['from_ends_on'] ?? null)?->toDateString(),
            'to_ends_on' => ($data['to_ends_on'] ?? null)?->toDateString(),
            'from_plan_id' => $data['from_plan_id'] ?? null,
            'to_plan_id' => $data['to_plan_id'] ?? null,
            'reason' => $reason,
            'actor' => $actor->key(),
            'actor_name' => $actor->name,
            'details' => $details === [] ? null : $details,
            'created_at' => Date::now(),
        ]);
    }

    private function syncSchool(Subscription $subscription): void
    {
        $school = School::query()->whereKey($subscription->school_id)->first();

        if (! $school instanceof School) {
            return;
        }

        if ($school->plan_id !== $subscription->plan_id) {
            $school->plan_id = $subscription->plan_id;
            $school->save();
        }

        if ($school->status !== SchoolStatus::Provisioning) {
            $this->schools->setStatus($school, $subscription->status->schoolStatus());
        }

        $this->limits->flush();
    }
}
