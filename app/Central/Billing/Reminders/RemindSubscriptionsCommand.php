<?php

declare(strict_types=1);

namespace App\Central\Billing\Reminders;

use App\Central\Billing\Enums\ReminderReason;
use App\Central\Billing\Models\SubscriptionReminder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * The daily "before the end" reminders (D-234): one SendSubscriptionReminder job per subscription due today, or
 * inline with `--sync`; `--school=<slug>` for one school. Scheduled daily after the tick by BillingServiceProvider.
 * Running it twice on a day sends nothing more.
 */
#[Description('Remind schools whose subscription or trial ends soon')]
#[Signature('spmb:subscriptions:remind {--sync : Run here instead of on the queue} {--school= : Only the school with this slug}')]
final class RemindSubscriptionsCommand extends Command
{
    public function handle(DueReminders $due, ReminderSender $sender): int
    {
        $slug = $this->option('school');
        $slug = is_string($slug) && $slug !== '' ? $slug : null;
        $sync = $this->option('sync') === true;
        $list = $due->today($slug);

        foreach ($list as [$id, $days]) {
            if ($sync) {
                $reminder = $sender->send($id, ReminderReason::BeforeEnd, $days);
                $this->line(sprintf('%s %d %s', $id, $days, $reminder instanceof SubscriptionReminder ? json_encode($reminder->channels) : 'already sent'));
            } else {
                dispatch(new SendSubscriptionReminder($id, ReminderReason::BeforeEnd, $days));
            }
        }

        $count = count($list);
        $this->info($sync ? "{$count} reminder(s) handled." : "{$count} reminder(s) queued.");

        return self::SUCCESS;
    }
}
