<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Models;

use App\Modules\Pendaftaran\Models\Concerns\AppendOnlyRows;
use App\Platform\Audit\Models\AppendOnlyBuilder;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One change of a registration's class, wave or area status (D-240), append-only. `changed_by` NULL means the
 * applicant or the system.
 *
 * @property int $id
 * @property int $registration_id
 * @property string $area
 * @property string|null $from_value
 * @property string|null $to_value
 * @property string|null $reason
 * @property int|null $changed_by
 * @property Carbon $created_at
 * @property-read Registration $registration
 */
#[Connection('tenant')]
#[Table(name: 'registration_history')]
#[Fillable(['registration_id', 'area', 'from_value', 'to_value', 'reason', 'changed_by'])]
#[UseEloquentBuilder(AppendOnlyBuilder::class)]
final class RegistrationHistory extends Model
{
    use AppendOnlyRows;

    public const null UPDATED_AT = null;

    /**
     * @return BelongsTo<Registration, $this>
     */
    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'registration_id' => 'integer',
            'changed_by' => 'integer',
            'created_at' => 'datetime',
        ];
    }
}
