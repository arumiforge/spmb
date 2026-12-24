<?php

declare(strict_types=1);

namespace App\Modules\Tes\Models;

use App\Models\User;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Tes\Enums\AssignmentStatus;
use Database\Factories\TestAssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * An applicant's current test seat (D-059; data dictionary C.6), at most one per registration. Seats change only
 * through App\Modules\Tes\Seats\SeatService, which logs one meaningful event on the registration for each change
 * (`test_allocated`, `test_assigned`, `test_moved`, `test_removed`) and a `test_schedule_changes` row, instead of
 * generic row changes (like the card tokens, D-247). `assigned_by` NULL means the automatic allocation.
 *
 * @property int $id
 * @property int $registration_id
 * @property int $session_id
 * @property int|null $seat_number
 * @property AssignmentStatus $status
 * @property Carbon|null $attended_at
 * @property int|null $recorded_by
 * @property int|null $assigned_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Registration $registration
 * @property-read TestSession $session
 */
#[Connection('tenant')]
#[Table(name: 'test_assignments')]
#[Fillable(['registration_id', 'session_id', 'seat_number', 'status', 'attended_at', 'recorded_by', 'assigned_by'])]
#[UseFactory(TestAssignmentFactory::class)]
final class TestAssignment extends Model
{
    /** @use HasFactory<TestAssignmentFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    #[Override]
    protected $attributes = ['status' => 'pending'];

    /**
     * @return BelongsTo<Registration, $this>
     */
    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    /**
     * The session, also when it was soft deleted later.
     *
     * @return BelongsTo<TestSession, $this>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(TestSession::class, 'session_id')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** Whether the seat may still be moved or taken away (not yet attended). */
    public function isMovable(): bool
    {
        return $this->status->isMovable();
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'registration_id' => 'integer',
            'session_id' => 'integer',
            'seat_number' => 'integer',
            'status' => AssignmentStatus::class,
            'attended_at' => 'datetime',
            'recorded_by' => 'integer',
            'assigned_by' => 'integer',
        ];
    }
}
