<?php

declare(strict_types=1);

namespace App\Central\Billing\Enums;

use App\Support\Enums\HasValues;

/**
 * Why a subscription reminder was sent (central `subscription_reminders.reason`, D-234).
 */
enum ReminderReason: string
{
    use HasValues;

    /** One of `platform.subscription.reminder_days` before the end date. */
    case BeforeEnd = 'before_end';
    /** The status changed (grace, read_only, suspended, archived, back to active). */
    case StatusChanged = 'status_changed';
}
