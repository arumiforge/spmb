<?php

declare(strict_types=1);

namespace App\Central\Billing\Reminders;

use App\Central\Billing\Enums\ReminderReason;
use App\Central\Billing\Enums\SubscriptionStatus;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Spatie\Multitenancy\Jobs\NotTenantAware;

/**
 * One subscription reminder (D-234) on the `messages` queue. It carries only the subscription id, the reason and
 * the day or status it is about; ReminderSender reads everything else when it runs, makes the school current only
 * to read its time zone and recipients, and sends at most one reminder per subscription per day.
 */
#[Timeout(120)]
#[Tries(3)]
final class SendSubscriptionReminder implements NotTenantAware, ShouldQueue
{
    use Queueable;

    public const string QUEUE = 'messages';

    public function __construct(
        public readonly string $subscriptionId,
        public readonly ReminderReason $reason,
        public readonly ?int $daysBefore = null,
        public readonly ?SubscriptionStatus $status = null,
    ) {
        $this->onQueue(self::QUEUE);
    }

    public function handle(ReminderSender $sender): void
    {
        $sender->send($this->subscriptionId, $this->reason, $this->daysBefore, $this->status);
    }
}
