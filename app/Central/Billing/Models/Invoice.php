<?php

declare(strict_types=1);

namespace App\Central\Billing\Models;

use App\Central\Billing\Enums\InvoiceStatus;
use App\Central\Models\School;
use App\Platform\Audit\Concerns\AuditsChanges;
use App\Platform\Audit\Contracts\Auditable;
use App\Platform\Plans\PlanPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An invoice for one subscription period (D-233). The plan's name, period and price are copied so a later change of
 * the plan does not change an issued invoice. `pdf_archive_id` points into the school's own `pdf_archive`.
 *
 * @property int $id
 * @property string $number
 * @property string $school_id
 * @property string $subscription_id
 * @property string|null $plan_id
 * @property string $plan_name
 * @property PlanPeriod $period
 * @property CarbonImmutable $period_starts_on
 * @property CarbonImmutable $period_ends_on
 * @property string $amount numeric(14,2)
 * @property InvoiceStatus $status
 * @property CarbonImmutable $issued_on
 * @property CarbonImmutable $due_on
 * @property CarbonImmutable|null $paid_at
 * @property int|null $pdf_archive_id
 * @property string $created_by AuditActor::key()
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read School $school required foreign key
 * @property-read Subscription $subscription required foreign key
 */
#[Connection('central')]
#[Table(name: 'subscription_invoices')]
#[Fillable(['number', 'school_id', 'subscription_id', 'plan_id', 'plan_name', 'period', 'period_starts_on', 'period_ends_on', 'amount', 'status', 'issued_on', 'due_on', 'paid_at', 'pdf_archive_id', 'created_by'])]
class Invoice extends Model implements Auditable
{
    use AuditsChanges;

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * @return BelongsTo<Subscription, $this>
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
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
        return ['created_at', 'updated_at'];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period' => PlanPeriod::class,
            'period_starts_on' => 'immutable_date',
            'period_ends_on' => 'immutable_date',
            'amount' => 'decimal:2',
            'status' => InvoiceStatus::class,
            'issued_on' => 'immutable_date',
            'due_on' => 'immutable_date',
            'paid_at' => 'immutable_datetime',
            'pdf_archive_id' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
