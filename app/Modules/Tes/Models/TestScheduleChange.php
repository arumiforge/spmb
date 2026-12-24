<?php

declare(strict_types=1);

namespace App\Modules\Tes\Models;

use App\Models\User;
use App\Modules\Pendaftaran\Models\Concerns\AppendOnlyRows;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Tes\Enums\ScheduleChangeKind;
use App\Platform\Audit\Models\AppendOnlyBuilder;
use Database\Factories\TestScheduleChangeFactory;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * One change of an applicant's test seat (D-059; data dictionary C.6), append-only: saving an existing row, deleting
 * one and mass updates or deletes are refused (the database revoke is the last guard on servers). `changed_by` NULL
 * means the system (automatic allocation).
 *
 * @property int $id
 * @property int $registration_id
 * @property int|null $from_session_id
 * @property int|null $to_session_id
 * @property ScheduleChangeKind $kind
 * @property string|null $reason
 * @property int|null $changed_by
 * @property Carbon $created_at
 * @property-read Registration $registration
 * @property-read TestSession|null $fromSession
 * @property-read TestSession|null $toSession
 */
#[Connection('tenant')]
#[Table(name: 'test_schedule_changes')]
#[Fillable(['registration_id', 'from_session_id', 'to_session_id', 'kind', 'reason', 'changed_by'])]
#[UseEloquentBuilder(AppendOnlyBuilder::class)]
#[UseFactory(TestScheduleChangeFactory::class)]
final class TestScheduleChange extends Model
{
    use AppendOnlyRows;

    /** @use HasFactory<TestScheduleChangeFactory> */
    use HasFactory;

    public const null UPDATED_AT = null;

    /**
     * The registration, also when it was soft deleted (the history stays readable).
     *
     * @return BelongsTo<Registration, $this>
     */
    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class)->withTrashed();
    }

    /**
     * @return BelongsTo<TestSession, $this>
     */
    public function fromSession(): BelongsTo
    {
        return $this->belongsTo(TestSession::class, 'from_session_id')->withTrashed();
    }

    /**
     * @return BelongsTo<TestSession, $this>
     */
    public function toSession(): BelongsTo
    {
        return $this->belongsTo(TestSession::class, 'to_session_id')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'registration_id' => 'integer',
            'from_session_id' => 'integer',
            'to_session_id' => 'integer',
            'kind' => ScheduleChangeKind::class,
            'changed_by' => 'integer',
            'created_at' => 'datetime',
        ];
    }
}
