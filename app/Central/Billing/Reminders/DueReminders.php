<?php

declare(strict_types=1);

namespace App\Central\Billing\Reminders;

use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Subscriptions\BillingClock;
use App\Central\Billing\Subscriptions\BillingSettings;
use App\Central\Models\School;
use App\Enums\SchoolStatus;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Facades\Date;

/**
 * The `before_end` reminders due today (D-234): trial and active subscriptions whose end date is one of
 * `platform.subscription.reminder_days` after today, counted in each school's own calendar day. The query keeps a
 * day of slack around the UTC date and BillingClock decides; ReminderSender checks again when it sends.
 */
final readonly class DueReminders
{
    public function __construct(private BillingClock $clock, private BillingSettings $settings) {}

    /**
     * @return list<array{0: string, 1: int}> [subscription id, days before the end]
     */
    public function today(?string $slug = null): array
    {
        $days = $this->settings->reminderDays();

        if ($days === []) {
            return [];
        }

        $utc = Date::now()->utc()->startOfDay();

        $subscriptions = Subscription::query()
            ->with('school')
            ->whereIn('status', [SubscriptionStatus::Trial->value, SubscriptionStatus::Active->value])
            ->whereDate('ends_on', '>=', $utc->copy()->addDays(min($days) - 1)->toDateString())
            ->whereDate('ends_on', '<=', $utc->copy()->addDays(max($days) + 1)->toDateString())
            ->whereHas('school', static function (Builder $query) use ($slug): void {
                $query->whereIn('status', [SchoolStatus::Active->value]);

                if ($slug !== null) {
                    $query->where('slug', $slug);
                }
            })
            ->orderBy('school_id')
            ->get();

        $due = [];

        foreach ($subscriptions as $subscription) {
            if (! $subscription->school instanceof School) {
                continue;
            }

            // Both as plain dates, so the school's zone and the app's zone cannot shift the count.
            $today = CarbonImmutable::parse($this->clock->today($subscription->school)->toDateString(), 'UTC');
            $before = (int) round($today->diffInDays(CarbonImmutable::parse($subscription->ends_on->toDateString(), 'UTC'), false));

            if (in_array($before, $days, true)) {
                $due[] = [$subscription->id, $before];
            }
        }

        return $due;
    }
}
