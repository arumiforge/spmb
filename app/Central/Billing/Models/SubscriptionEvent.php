<?php

declare(strict_types=1);

namespace App\Central\Billing\Models;

use App\Central\Billing\Enums\SubscriptionEventType;
use App\Central\Billing\Enums\SubscriptionStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line of a subscription's history (append-only, D-230): what changed, why and who did it. `actor` is
 * AuditActor::key() (`platform_user:3`, `system:spmb:subscriptions:tick`, …), `actor_name` the name shown.
 *
 * @property int $id
 * @property string $subscription_id
 * @property string $school_id
 * @property SubscriptionEventType $type
 * @property SubscriptionStatus|null $from_status
 * @property SubscriptionStatus|null $to_status
 * @property CarbonImmutable|null $from_ends_on
 * @property CarbonImmutable|null $to_ends_on
 * @property string|null $from_plan_id
 * @property string|null $to_plan_id
 * @property string|null $reason
 * @property string $actor
 * @property string|null $actor_name
 * @property array<string, mixed>|null $details
 * @property CarbonImmutable $created_at
 * @property-read Subscription $subscription required foreign key
 */
#[Connection('central')]
#[Table(name: 'subscription_events')]
#[Fillable(['subscription_id', 'school_id', 'type', 'from_status', 'to_status', 'from_ends_on', 'to_ends_on', 'from_plan_id', 'to_plan_id', 'reason', 'actor', 'actor_name', 'details', 'created_at'])]
class SubscriptionEvent extends Model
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
            'type' => SubscriptionEventType::class,
            'from_status' => SubscriptionStatus::class,
            'to_status' => SubscriptionStatus::class,
            'from_ends_on' => 'immutable_date',
            'to_ends_on' => 'immutable_date',
            'details' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }
}
