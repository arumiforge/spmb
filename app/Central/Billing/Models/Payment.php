<?php

declare(strict_types=1);

namespace App\Central\Billing\Models;

use App\Central\Billing\Enums\PaymentMethod;
use App\Central\Billing\Enums\PaymentSource;
use App\Central\Billing\Enums\PaymentStatus;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Platform\Audit\Concerns\AuditsChanges;
use App\Platform\Audit\Contracts\Auditable;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A subscription payment (D-233): sent by the school's Super Admin with a proof, or recorded by a Platform Admin.
 * A Platform Admin confirms it (the subscription is extended by the plan's period, a receipt is issued) or rejects
 * it with a reason. `submitted_by` is AuditActor::key() of whoever sent or recorded it.
 *
 * @property int $id
 * @property string $school_id
 * @property string $subscription_id
 * @property int|null $invoice_id
 * @property PaymentSource $source
 * @property PaymentMethod $method
 * @property string $amount numeric(14,2)
 * @property CarbonImmutable $paid_on
 * @property string|null $reference
 * @property string|null $note
 * @property PaymentStatus $status
 * @property string $submitted_by
 * @property string|null $submitted_by_name
 * @property int|null $decided_by platform user
 * @property CarbonImmutable|null $decided_at
 * @property string|null $rejection_reason
 * @property string|null $receipt_number
 * @property int|null $receipt_pdf_archive_id
 * @property CarbonImmutable|null $extended_from
 * @property CarbonImmutable|null $extended_to
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read School $school required foreign key
 * @property-read Subscription $subscription required foreign key
 * @property-read Invoice|null $invoice
 */
#[Connection('central')]
#[Table(name: 'subscription_payments')]
#[Fillable(['school_id', 'subscription_id', 'invoice_id', 'source', 'method', 'amount', 'paid_on', 'reference', 'note', 'status', 'submitted_by', 'submitted_by_name', 'decided_by', 'decided_at', 'rejection_reason', 'receipt_number', 'receipt_pdf_archive_id', 'extended_from', 'extended_to'])]
class Payment extends Model implements Auditable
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
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * @return BelongsTo<PlatformUser, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(PlatformUser::class, 'decided_by');
    }

    /**
     * @return HasMany<PaymentProof, $this>
     */
    public function proofs(): HasMany
    {
        return $this->hasMany(PaymentProof::class);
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
            'source' => PaymentSource::class,
            'method' => PaymentMethod::class,
            'amount' => 'decimal:2',
            'paid_on' => 'immutable_date',
            'status' => PaymentStatus::class,
            'decided_by' => 'integer',
            'decided_at' => 'immutable_datetime',
            'receipt_pdf_archive_id' => 'integer',
            'extended_from' => 'immutable_date',
            'extended_to' => 'immutable_date',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
