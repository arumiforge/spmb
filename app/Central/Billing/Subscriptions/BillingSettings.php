<?php

declare(strict_types=1);

namespace App\Central\Billing\Subscriptions;

use App\Platform\Settings\Contracts\PlatformSettings;

/**
 * Typed reads of the `platform.subscription.*` settings (rewrite plan §5.1, D-230).
 * Resolve it per use (it reads the scoped PlatformSettings), never keep it in a singleton.
 */
final readonly class BillingSettings
{
    public function __construct(private PlatformSettings $settings) {}

    public function trialDays(): int
    {
        return $this->int('platform.subscription.trial_days', 30);
    }

    public function graceDays(): int
    {
        return $this->int('platform.subscription.grace_days', 14);
    }

    public function readOnlyDays(): int
    {
        return $this->int('platform.subscription.read_only_days', 30);
    }

    public function archiveAfterDays(): int
    {
        return $this->int('platform.subscription.archive_after_days', 180);
    }

    /**
     * @return list<int> days before the end date a reminder goes out, largest first
     */
    public function reminderDays(): array
    {
        $days = $this->settings->get('platform.subscription.reminder_days', [30, 14, 7, 3, 1]);
        $days = is_array($days) ? array_values(array_filter(array_map(static fn (mixed $day): int => is_numeric($day) ? (int) $day : 0, $days), static fn (int $day): bool => $day > 0)) : [];
        rsort($days);

        return array_values(array_unique($days));
    }

    public function holdDuringOpenWave(): bool
    {
        return (bool) $this->settings->get('platform.subscription.hold_during_open_wave', true);
    }

    public function proofMaxKilobytes(): int
    {
        return $this->int('platform.subscription.proof_max_kb', 5120);
    }

    public function invoiceDueDays(): int
    {
        return $this->int('platform.subscription.invoice_due_days', 14);
    }

    private function int(string $key, int $default): int
    {
        $value = $this->settings->get($key, $default);

        return is_numeric($value) ? max(0, (int) $value) : $default;
    }
}
