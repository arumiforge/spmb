<?php

declare(strict_types=1);

namespace App\Central\Billing\Models;

use App\Central\Billing\Enums\ReminderReason;
use App\Central\Billing\Enums\SubscriptionStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A reminder sent to a school about its subscription (D-234); unique per (subscription, day). `channels` records
 * what each channel did, e.g. `{"mail": "sent", "whatsapp": "skipped:no_number"}`.
 *
 * @property int $id
 * @property string $subscription_id
 * @property string $school_id
 * @property CarbonImmutable $sent_on
 * @property ReminderReason $reason
 * @property int|null $days_before
 * @property SubscriptionStatus|null $status
 * @property array<string, string> $channels
 * @property CarbonImmutable $created_at
 * @property-read Subscription $subscription required foreign key
 */
#[Connection('central')]
#[Table(name: 'subscription_reminders')]
#[Fillable(['subscription_id', 'school_id', 'sent_on', 'reason', 'days_before', 'status', 'channels', 'created_at'])]
class SubscriptionReminder extends Model
{
    public const null UPDATED_AT = null;

    /**
     * @return BelongsTo<Subscription, $this>
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sent_on' => 'immutable_date',
            'reason' => ReminderReason::class,
            'days_before' => 'integer',
            'status' => SubscriptionStatus::class,
            'channels' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }
}
