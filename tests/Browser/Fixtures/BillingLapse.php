<?php

declare(strict_types=1);

namespace Tests\Browser\Fixtures;

use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Lifecycle\SchoolTick;
use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Subscriptions\BillingClock;
use App\Central\Billing\Subscriptions\BillingSettings;
use App\Central\Models\School;
use App\Console\Commands\Testing\BrowserFixture;
use Carbon\CarbonImmutable;
use RuntimeException;

/**
 * TESTING ONLY (central): time passes for the subscription of the school `$data['school']` (slug) until its next
 * lapse step is due today, then the daily tick runs for that school (D-231). Trial or active: the last day becomes
 * yesterday (→ grace). Grace: it started `grace_days` ago (→ read_only). Read-only: it started `read_only_days` ago
 * (→ suspended). The dates are moved straight in the table, as the calendar would; every status change itself goes
 * through the real tick (SchoolTick → SubscriptionLifecycle → SubscriptionChanges), with its history and audit.
 */
final class BillingLapse implements BrowserFixture
{
    public function __invoke(array $data): array
    {
        $slug = is_string($data['school'] ?? null) ? $data['school'] : '';
        $school = School::query()->where('slug', $slug)->first()
            ?? throw new RuntimeException("Unknown school [{$slug}].");
        $subscription = Subscription::query()->where('school_id', $school->id)->first()
            ?? throw new RuntimeException("School [{$slug}] has no subscription.");

        $today = resolve(BillingClock::class)->today($school);
        $settings = resolve(BillingSettings::class);

        $rewind = match ($subscription->status) {
            SubscriptionStatus::Trial, SubscriptionStatus::Active => ['ends_on' => $today->subDay()],
            SubscriptionStatus::Grace => ['status_since' => $today->subDays($settings->graceDays())],
            SubscriptionStatus::ReadOnly => ['status_since' => $today->subDays($settings->readOnlyDays())],
            default => throw new RuntimeException("No lapse step after [{$subscription->status->value}]."),
        };

        $dates = array_map(static fn (CarbonImmutable $day): string => $day->toDateString(), $rewind);

        // Keep the first day on or before the moved dates, as it would be after that much time.
        $dates['starts_on'] = min($subscription->starts_on->toDateString(), ...array_values($dates));

        Subscription::query()->whereKey($subscription->id)->toBase()->update($dates);

        $moved = resolve(SchoolTick::class)->run($school->id);
        $subscription->refresh();

        return [
            'moved' => array_map(static fn (SubscriptionStatus $status): string => $status->value, $moved),
            'status' => $subscription->status->value,
            'endsOn' => $subscription->ends_on->toDateString(),
        ];
    }
}
