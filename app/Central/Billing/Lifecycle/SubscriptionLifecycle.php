<?php

declare(strict_types=1);

namespace App\Central\Billing\Lifecycle;

use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Subscriptions\BillingSettings;
use App\Central\Billing\Subscriptions\SubscriptionChanges;
use Carbon\CarbonImmutable;

/**
 * The daily rules of a subscription (D-168, D-231), counted in the school's calendar days from `status_since`:
 *
 * - trial or active, and today is after `ends_on` → grace from `ends_on` + 1 day;
 * - grace for `grace_days` → read_only; read_only for `read_only_days` → suspended; suspended for
 *   `archive_after_days` → archived. Each step starts on the day the previous one ran out, so a tick that is days
 *   late catches up (several steps in one run, each with its own day).
 * - Hold: while the hold setting is on and the school has an open registration wave, nothing leaves grace; the hold
 *   is recorded once. When it ends (the wave closed or the setting was switched off) a grace that already ran out
 *   moves to read_only on that day, so the held days do not count against the school.
 *
 * Running it twice on the same day changes nothing. Every change goes through SubscriptionChanges.
 */
final readonly class SubscriptionLifecycle
{
    public const string HOLD_REASON = 'Gelombang pendaftaran sedang dibuka';

    public const string RELEASE_WAVE_CLOSED = 'Gelombang pendaftaran sudah ditutup';

    public const string RELEASE_SETTING_OFF = 'Penahanan selama gelombang dibuka dimatikan';

    /** More steps than the chain has; guards against a loop on bad data. */
    private const int MAX_STEPS = 8;

    public function __construct(
        private SubscriptionChanges $changes,
        private BillingSettings $settings,
    ) {}

    /**
     * Whether `advance()` may need to know about an open registration wave today (so the caller only reads the
     * school's waves when it matters).
     */
    public function needsWaveCheck(Subscription $subscription, CarbonImmutable $today): bool
    {
        if (! $this->settings->holdDuringOpenWave()) {
            return false;
        }

        return $subscription->status === SubscriptionStatus::Grace
            || ($subscription->status->isCurrent() && $this->day($today)->greaterThan($subscription->ends_on));
    }

    /**
     * Applies the rules up to `$today`. `$waveOpen` says whether the school has an open registration wave now.
     *
     * @return list<SubscriptionStatus> the statuses moved to, in order
     */
    public function advance(Subscription $subscription, CarbonImmutable $today, bool $waveOpen): array
    {
        $today = $this->day($today);
        $hold = $waveOpen && $this->settings->holdDuringOpenWave();
        $moved = [];

        for ($step = 0; $step < self::MAX_STEPS; $step++) {
            $next = $this->step($subscription, $today, $hold);

            if (! $next instanceof SubscriptionStatus) {
                break;
            }

            $moved[] = $next;
        }

        return $moved;
    }

    /**
     * The school's calendar day as a date in the application zone, like the `date` columns it is compared with
     * (comparing midnight in Jayapura with midnight in UTC would be off by a day).
     */
    private function day(CarbonImmutable $today): CarbonImmutable
    {
        return CarbonImmutable::parse($today->toDateString());
    }

    /**
     * One rule; returns the status moved to, or null when the subscription stays where it is today.
     */
    private function step(Subscription $subscription, CarbonImmutable $today, bool $hold): ?SubscriptionStatus
    {
        $since = $subscription->status_since->startOfDay();

        return match ($subscription->status) {
            SubscriptionStatus::Trial, SubscriptionStatus::Active => $today->greaterThan($subscription->ends_on)
                ? $this->move($subscription, SubscriptionStatus::Grace, 'Masa berlaku habis', $subscription->ends_on->addDay(), $today)
                : null,
            SubscriptionStatus::Grace => $this->leaveGrace($subscription, $since, $today, $hold),
            SubscriptionStatus::ReadOnly => $this->after($subscription, $since->addDays($this->settings->readOnlyDays()), SubscriptionStatus::Suspended, 'Masa hanya-baca habis', $today),
            SubscriptionStatus::Suspended => $this->after($subscription, $since->addDays($this->settings->archiveAfterDays()), SubscriptionStatus::Archived, 'Masa dihentikan habis', $today),
            SubscriptionStatus::Archived => null,
        };
    }

    private function leaveGrace(Subscription $subscription, CarbonImmutable $since, CarbonImmutable $today, bool $hold): ?SubscriptionStatus
    {
        $due = $since->addDays($this->settings->graceDays());
        $wasHeld = $subscription->isHeld();

        if ($wasHeld && ! $hold) {
            $this->changes->releaseHold(
                $subscription,
                $this->settings->holdDuringOpenWave() ? self::RELEASE_WAVE_CLOSED : self::RELEASE_SETTING_OFF,
            );
        }

        if ($today->lessThan($due)) {
            return null;
        }

        if ($hold) {
            $this->changes->hold($subscription, self::HOLD_REASON, $today);

            return null;
        }

        // After a hold the read-only days count from the day it ended, not from the end of grace.
        return $this->move($subscription, SubscriptionStatus::ReadOnly, 'Masa tenggang habis', $wasHeld ? $today : $due, $today);
    }

    private function after(Subscription $subscription, CarbonImmutable $due, SubscriptionStatus $to, string $reason, CarbonImmutable $today): ?SubscriptionStatus
    {
        return $today->greaterThanOrEqualTo($due) ? $this->move($subscription, $to, $reason, $due, $today) : null;
    }

    private function move(Subscription $subscription, SubscriptionStatus $to, string $reason, CarbonImmutable $on, CarbonImmutable $today): SubscriptionStatus
    {
        $this->changes->transition($subscription, $to, $reason, $on, [
            'effective_on' => $on->toDateString(),
            'ticked_on' => $today->toDateString(),
        ]);

        return $to;
    }
}
