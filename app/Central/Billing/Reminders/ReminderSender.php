<?php

declare(strict_types=1);

namespace App\Central\Billing\Reminders;

use App\Central\Billing\Enums\ReminderReason;
use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Models\SubscriptionReminder;
use App\Central\Billing\Notifications\SubscriptionReminderMail;
use App\Central\Billing\Notifications\WhatsApp\NullWhatsApp;
use App\Central\Billing\Notifications\WhatsApp\WhatsAppSenders;
use App\Central\Billing\Subscriptions\BillingClock;
use App\Central\Billing\Subscriptions\BillingSettings;
use App\Central\Models\School;
use App\Enums\SchoolStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends one subscription reminder (D-234), at most one per subscription per school calendar day: the
 * `subscription_reminders` row is written first (unique per subscription and day) and nothing is sent when it
 * already exists, so a second run, a retried job or a second status change on the same day sends nothing. The row
 * then records what each channel did. Holds no state between calls (Octane, queue workers).
 */
final readonly class ReminderSender
{
    /** Statuses whose start is announced; `active` only after a lapse (the listener decides that). */
    public const array ANNOUNCED = [
        SubscriptionStatus::Grace,
        SubscriptionStatus::ReadOnly,
        SubscriptionStatus::Suspended,
        SubscriptionStatus::Archived,
        SubscriptionStatus::Active,
    ];

    public function __construct(
        private BillingClock $clock,
        private BillingSettings $settings,
        private WhatsAppSenders $whatsapp,
    ) {}

    /**
     * @param  int|null  $daysBefore  for `before_end`: the configured day it is due on
     * @param  SubscriptionStatus|null  $status  for `status_changed`: the status announced; a stale job (the
     *                                           status moved on since) sends nothing, the newer change has its own
     * @return SubscriptionReminder|null the reminder written, or null when nothing was due or it was already sent
     */
    public function send(string $subscriptionId, ReminderReason $reason, ?int $daysBefore = null, ?SubscriptionStatus $status = null): ?SubscriptionReminder
    {
        $subscription = Subscription::query()->with('school')->find($subscriptionId);

        if (! $subscription instanceof Subscription || ! $subscription->school instanceof School) {
            return null;
        }

        $school = $subscription->school;

        if ($school->status === SchoolStatus::Provisioning) {
            return null;
        }

        $today = $this->clock->today($school);

        if (! $this->due($subscription, $reason, $daysBefore, $status, $today)) {
            return null;
        }

        $inserted = DB::connection('central')->table('subscription_reminders')->insertOrIgnore([
            'subscription_id' => $subscription->id,
            'school_id' => $school->id,
            'sent_on' => $today->toDateString(),
            'reason' => $reason->value,
            'days_before' => $reason === ReminderReason::BeforeEnd ? $daysBefore : null,
            'status' => $subscription->status->value,
            'channels' => '{}',
            'created_at' => Date::now(),
        ]);

        if ($inserted === 0) {
            return null;
        }

        $reminder = SubscriptionReminder::query()
            ->where('subscription_id', $subscription->id)
            ->whereDate('sent_on', $today->toDateString())
            ->sole();

        $recipients = ReminderRecipients::for($school);
        $message = ReminderMessage::make(
            $reason,
            $subscription->status,
            $daysBefore,
            $subscription->ends_on,
            $subscription->status_since,
            $recipients->schoolName,
            $subscription->status === SubscriptionStatus::Archived ? null : $recipients->url,
        );

        $reminder->channels = [
            'mail' => $this->mail($recipients, $message),
            'whatsapp' => $this->whatsapp($recipients, $message),
        ];
        $reminder->save();

        return $reminder;
    }

    private function due(Subscription $subscription, ReminderReason $reason, ?int $daysBefore, ?SubscriptionStatus $expected, CarbonImmutable $today): bool
    {
        if ($reason === ReminderReason::BeforeEnd) {
            return $daysBefore !== null
                && in_array($daysBefore, $this->settings->reminderDays(), true)
                && $subscription->status->isCurrent()
                && $today->addDays($daysBefore)->toDateString() === $subscription->ends_on->toDateString();
        }

        return in_array($subscription->status, self::ANNOUNCED, true)
            && (! $expected instanceof SubscriptionStatus || $expected === $subscription->status);
    }

    private function mail(ReminderRecipients $recipients, ReminderMessage $message): string
    {
        if ($recipients->emails === []) {
            return 'skipped:no_recipient';
        }

        $sent = 0;

        foreach ($recipients->emails as $email => $name) {
            try {
                Mail::to($email, $name === '' ? null : $name)->send(new SubscriptionReminderMail($message, $name === '' ? null : $name));
                $sent++;
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return match (true) {
            $sent === count($recipients->emails) => 'sent',
            $sent === 0 => 'failed',
            default => 'partial',
        };
    }

    private function whatsapp(ReminderRecipients $recipients, ReminderMessage $message): string
    {
        $driver = $this->whatsapp->driver();

        if ($driver instanceof NullWhatsApp) {
            return $driver->send('', '');
        }

        if ($recipients->whatsapp === null) {
            return 'skipped:no_number';
        }

        try {
            return $driver->send($recipients->whatsapp, $message->whatsappText);
        } catch (Throwable $exception) {
            report($exception);

            return 'failed';
        }
    }
}
