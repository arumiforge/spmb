<?php

declare(strict_types=1);

namespace App\Central\Billing\Models;

use App\Platform\Audit\Concerns\AuditsChanges;
use App\Platform\Audit\Contracts\Auditable;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A proof file (image or PDF) for a payment, kept on the school's own storage (`schools/<uuid>/billing/proofs/…`,
 * D-233). The row keeps where it is and what it is; the file is served only through the billing pages.
 *
 * @property int $id
 * @property int $payment_id
 * @property string $school_id
 * @property string $path
 * @property string $original_name
 * @property string $mime_type
 * @property int $size_bytes
 * @property string $sha256
 * @property CarbonImmutable $created_at
 * @property-read Payment $payment required foreign key
 */
#[Connection('central')]
#[Table(name: 'subscription_payment_proofs')]
#[Fillable(['payment_id', 'school_id', 'path', 'original_name', 'mime_type', 'size_bytes', 'sha256', 'created_at'])]
class PaymentProof extends Model implements Auditable
{
    use AuditsChanges;

    public const null UPDATED_AT = null;

    /**
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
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
        return ['created_at'];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }
}
