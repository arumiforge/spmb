<?php

declare(strict_types=1);

namespace App\Central\Billing\Reminders;

use App\Central\Billing\Enums\ReminderReason;
use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Events\SubscriptionStatusChanged;

/**
 * Queues a `status_changed` reminder (D-234) when a subscription moves to grace, read_only, suspended or archived,
 * or back to active after a lapse. Runs after the central transaction commits (the event says so).
 */
final readonly class QueueStatusReminder
{
    public function handle(SubscriptionStatusChanged $event): void
    {
        if (! self::announces($event->from, $event->to)) {
            return;
        }

        dispatch(new SendSubscriptionReminder($event->subscription->id, ReminderReason::StatusChanged, status: $event->to));
    }

    public static function announces(SubscriptionStatus $from, SubscriptionStatus $to): bool
    {
        return match ($to) {
            SubscriptionStatus::Grace, SubscriptionStatus::ReadOnly, SubscriptionStatus::Suspended, SubscriptionStatus::Archived => true,
            SubscriptionStatus::Active => ! $from->isCurrent(),
            SubscriptionStatus::Trial => false,
        };
    }
}
