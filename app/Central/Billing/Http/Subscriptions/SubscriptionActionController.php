<?php

declare(strict_types=1);

namespace App\Central\Billing\Http\Subscriptions;

use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Subscriptions\BillingClock;
use App\Central\Billing\Subscriptions\SubscriptionChanges;
use App\Central\Models\School;
use App\Enums\SchoolStatus;
use App\Platform\Plans\Models\Plan;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Manual subscription actions of a Platform Admin (D-230): start, extend to a date, change plan, suspend, activate
 * and archive. Each needs a reason (max 500 characters) and goes through SubscriptionChanges, which writes the
 * history line, the audit row and the school's status. "Today" is the school's own calendar day (BillingClock).
 */
final readonly class SubscriptionActionController
{
    public function __construct(private SubscriptionChanges $changes, private BillingClock $clock) {}

    public function start(Request $request, School $school): RedirectResponse
    {
        Gate::authorize('update', $school);

        if ($school->status === SchoolStatus::Provisioning) {
            return $this->refuse($school, 'provisioning');
        }

        if (Subscription::query()->where('school_id', $school->id)->exists()) {
            return $this->refuse($school, 'alreadyStarted');
        }

        $data = $request->validate([
            ...self::reasonRules(),
            'plan_id' => ['required', 'string', Rule::in(Plan::choosable()->pluck('id')->all())],
            'status' => ['required', Rule::in([SubscriptionStatus::Trial->value, SubscriptionStatus::Active->value])],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
        ], [
            ...self::reasonMessages(),
            'plan_id.required' => SubscriptionCopy::get('validation.planRequired'),
            'plan_id.string' => SubscriptionCopy::get('validation.planUnknown'),
            'plan_id.in' => SubscriptionCopy::get('validation.planUnknown'),
            'status.required' => SubscriptionCopy::get('validation.statusUnknown'),
            'status.in' => SubscriptionCopy::get('validation.statusUnknown'),
            'starts_on.required' => SubscriptionCopy::get('validation.dateRequired'),
            'starts_on.date_format' => SubscriptionCopy::get('validation.dateFormat'),
            'ends_on.required' => SubscriptionCopy::get('validation.dateRequired'),
            'ends_on.date_format' => SubscriptionCopy::get('validation.dateFormat'),
            'ends_on.after_or_equal' => SubscriptionCopy::get('validation.endsBeforeStart'),
        ]);

        $this->changes->start(
            $school,
            Plan::query()->findOrFail($this->text($data, 'plan_id')),
            SubscriptionStatus::from($this->text($data, 'status')),
            CarbonImmutable::parse($this->text($data, 'starts_on')),
            CarbonImmutable::parse($this->text($data, 'ends_on')),
            $this->text($data, 'reason'),
        );

        return $this->done($school, 'started');
    }

    public function extend(Request $request, School $school): RedirectResponse
    {
        Gate::authorize('update', $school);
        $subscription = $this->subscriptionOf($school);

        if (! $subscription instanceof Subscription) {
            return $this->refuse($school, 'noSubscription');
        }

        $data = $request->validate([
            ...self::reasonRules(),
            'to' => ['required', 'date_format:Y-m-d', 'after:'.$subscription->ends_on->toDateString()],
        ], [
            ...self::reasonMessages(),
            'to.required' => SubscriptionCopy::get('validation.dateRequired'),
            'to.date_format' => SubscriptionCopy::get('validation.dateFormat'),
            'to.after' => SubscriptionCopy::get('validation.toNotLater'),
        ]);

        $this->changes->extend($subscription, CarbonImmutable::parse($this->text($data, 'to')), $this->text($data, 'reason'), $this->clock->today($school));

        return $this->done($school, 'extended');
    }

    public function changePlan(Request $request, School $school): RedirectResponse
    {
        Gate::authorize('update', $school);
        $subscription = $this->subscriptionOf($school);

        if (! $subscription instanceof Subscription) {
            return $this->refuse($school, 'noSubscription');
        }

        $data = $request->validate([
            ...self::reasonRules(),
            'plan_id' => [
                'required',
                'string',
                Rule::in(Plan::choosable()->pluck('id')->all()),
                Rule::notIn(array_filter([$subscription->plan_id])),
            ],
        ], [
            ...self::reasonMessages(),
            'plan_id.required' => SubscriptionCopy::get('validation.planRequired'),
            'plan_id.string' => SubscriptionCopy::get('validation.planUnknown'),
            'plan_id.in' => SubscriptionCopy::get('validation.planUnknown'),
            'plan_id.not_in' => SubscriptionCopy::get('validation.planSame'),
        ]);

        $this->changes->changePlan($subscription, Plan::query()->findOrFail($this->text($data, 'plan_id')), $this->text($data, 'reason'));

        return $this->done($school, 'planChanged');
    }

    public function suspend(Request $request, School $school): RedirectResponse
    {
        return $this->transition($request, $school, SubscriptionStatus::Suspended, 'suspended');
    }

    public function activate(Request $request, School $school): RedirectResponse
    {
        return $this->transition($request, $school, SubscriptionStatus::Active, 'activated');
    }

    public function archive(Request $request, School $school): RedirectResponse
    {
        return $this->transition($request, $school, SubscriptionStatus::Archived, 'archived');
    }

    /**
     * @return array<string, list<string>>
     */
    public static function reasonRules(): array
    {
        return ['reason' => ['required', 'string', 'max:500']];
    }

    /**
     * @return array<string, string>
     */
    public static function reasonMessages(): array
    {
        return [
            'reason.required' => SubscriptionCopy::get('validation.reasonRequired'),
            'reason.string' => SubscriptionCopy::get('validation.reasonRequired'),
            'reason.max' => SubscriptionCopy::get('validation.reasonTooLong'),
        ];
    }

    private function transition(Request $request, School $school, SubscriptionStatus $to, string $message): RedirectResponse
    {
        Gate::authorize('update', $school);
        $subscription = $this->subscriptionOf($school);

        if (! $subscription instanceof Subscription) {
            return $this->refuse($school, 'noSubscription');
        }

        if (! SubscriptionChanges::allowsManual($subscription, $to)) {
            return $this->refuse($school, 'refused');
        }

        $data = $request->validate(self::reasonRules(), self::reasonMessages());
        $this->changes->transition($subscription, $to, $this->text($data, 'reason'), $this->clock->today($school));

        return $this->done($school, $message);
    }

    private function subscriptionOf(School $school): ?Subscription
    {
        return Subscription::query()->where('school_id', $school->id)->first();
    }

    private function done(School $school, string $message): RedirectResponse
    {
        Inertia::flash('success', SubscriptionCopy::get($message, ['name' => $school->name]));

        return redirect(SubscriptionController::path($school));
    }

    private function refuse(School $school, string $message): RedirectResponse
    {
        Inertia::flash('error', SubscriptionCopy::get($message));

        return redirect(SubscriptionController::path($school));
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    private function text(array $data, string $key): string
    {
        $value = $data[$key] ?? '';

        return is_string($value) ? trim($value) : '';
    }
}
