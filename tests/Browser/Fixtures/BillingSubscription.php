<?php

declare(strict_types=1);

namespace Tests\Browser\Fixtures;

use App\Central\Billing\Models\Subscription;
use App\Central\Models\School;
use App\Console\Commands\Testing\BrowserFixture;
use App\Platform\Plans\Models\Plan;
use RuntimeException;

/**
 * The subscription of the school `$data['school']` (slug), read only (central): status, plan code and period, and
 * its first and last day, so a spec can tell which end date the pages should show.
 */
final class BillingSubscription implements BrowserFixture
{
    public function __invoke(array $data): array
    {
        $slug = is_string($data['school'] ?? null) ? $data['school'] : '';
        $school = School::query()->where('slug', $slug)->first()
            ?? throw new RuntimeException("Unknown school [{$slug}].");
        $subscription = Subscription::query()->with('plan')->where('school_id', $school->id)->first();

        if (! $subscription instanceof Subscription) {
            return ['status' => null];
        }

        $plan = $subscription->plan;

        return [
            'status' => $subscription->status->value,
            'schoolStatus' => $school->status->value,
            'plan' => $plan instanceof Plan ? $plan->code : null,
            'period' => $plan instanceof Plan ? $plan->period->value : null,
            'startsOn' => $subscription->starts_on->toDateString(),
            'endsOn' => $subscription->ends_on->toDateString(),
        ];
    }
}
