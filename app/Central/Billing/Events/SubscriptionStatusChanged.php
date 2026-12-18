<?php

declare(strict_types=1);

namespace App\Central\Billing\Events;

use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Models\Subscription;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A subscription changed status (manual action or the daily tick). Dispatched after the central transaction commits;
 * reminders (D-234) listen to it.
 */
final readonly class SubscriptionStatusChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public Subscription $subscription,
        public SubscriptionStatus $from,
        public SubscriptionStatus $to,
        public string $reason,
    ) {}
}
