<?php

declare(strict_types=1);

namespace App\Central\Billing\Models;

use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Models\School;
use App\Platform\Audit\Concerns\AuditsChanges;
use App\Platform\Audit\Contracts\Auditable;
use App\Platform\Plans\Models\Plan;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A school's one current subscription (D-168, D-230). Write it through SubscriptionChanges, which keeps the history
 * (SubscriptionEvent) and the school's status in step; the model itself writes a central audit row on every change.
 *
 * @property string $id UUID v7
 * @property string $school_id
 * @property string|null $plan_id
 * @property SubscriptionStatus $status
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable $ends_on last paid (or trial) day
 * @property CarbonImmutable $status_since first day of the current status
 * @property CarbonImmutable|null $held_since day the open-wave hold began (D-168), null when not held
 * @property string|null $hold_reason
 * @property CarbonImmutable|null $ticked_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read School $school required foreign key
 * @property-read Plan|null $plan
 */
#[Connection('central')]
#[Table(name: 'subscriptions')]
#[Fillable(['school_id', 'plan_id', 'status', 'starts_on', 'ends_on', 'status_since', 'held_since', 'hold_reason', 'ticked_at'])]
class Subscription extends Model implements Auditable
{
    use AuditsChanges;
    use HasUuids;

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * @return HasMany<SubscriptionEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(SubscriptionEvent::class);
    }

    /**
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function isHeld(): bool
    {
        return $this->held_since !== null;
    }

    /**
     * @return list<string>
     */
    public function auditSensitiveAttributes(): array
    {
        return [];
    }

    /**
     * @return list<string>
     */
    public function auditExcludedAttributes(): array
    {
        return ['ticked_at', 'created_at', 'updated_at'];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => SubscriptionStatus::class,
            'starts_on' => 'immutable_date',
            'ends_on' => 'immutable_date',
            'status_since' => 'immutable_date',
            'held_since' => 'immutable_date',
            'ticked_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
