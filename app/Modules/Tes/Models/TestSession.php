<?php

declare(strict_types=1);

namespace App\Modules\Tes\Models;

use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Tes\Models\Casts\ClockTime;
use App\Platform\Audit\Concerns\AuditsChanges;
use App\Platform\Audit\Contracts\Auditable;
use Carbon\CarbonInterface;
use Database\Factories\TestSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Override;

/**
 * One placement test session: a room on a date between two school-local clock times, with a quota of seats (D-059;
 * data dictionary C.6). `wave_id` NULL means every wave. An inactive session takes no new seats; a session with seats
 * is switched off, never deleted. Seats change only through App\Modules\Tes\Seats\SeatService. Audited.
 *
 * @property int $id
 * @property int $academic_year_id
 * @property int|null $wave_id
 * @property Carbon $test_date
 * @property string $starts_at `H:i`, school-local
 * @property string $ends_at `H:i`, school-local
 * @property int $room_id
 * @property int $quota
 * @property string|null $label
 * @property bool $is_active
 * @property string|null $notes
 * @property int|null $assignments_count from withCount('assignments')
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read TestRoom $room
 * @property-read RegistrationWave|null $wave
 * @property-read AcademicYear $academicYear
 */
#[Connection('tenant')]
#[Table(name: 'test_sessions')]
#[Fillable([
    'academic_year_id', 'wave_id', 'test_date', 'starts_at', 'ends_at', 'room_id', 'quota', 'label', 'is_active',
    'notes',
])]
#[UseFactory(TestSessionFactory::class)]
final class TestSession extends Model implements Auditable
{
    use AuditsChanges;

    /** @use HasFactory<TestSessionFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * The room, also when it was soft deleted later.
     *
     * @return BelongsTo<TestRoom, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(TestRoom::class, 'room_id')->withTrashed();
    }

    /**
     * @return BelongsTo<RegistrationWave, $this>
     */
    public function wave(): BelongsTo
    {
        return $this->belongsTo(RegistrationWave::class, 'wave_id');
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * @return HasMany<TestAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(TestAssignment::class, 'session_id');
    }

    /**
     * Seats still free: the quota less the current seats (never below zero). Uses `assignments_count` when the
     * query loaded it (withCount), else counts.
     */
    public function freeSeats(): int
    {
        $taken = $this->assignments_count ?? $this->assignments()->count();

        return max(0, $this->quota - $taken);
    }

    public function isFull(): bool
    {
        return $this->freeSeats() === 0;
    }

    /** Whether the session's date is before today in the school's time zone ("past", D-064). */
    public function isPast(): bool
    {
        return $this->test_date->toDateString() < now(resolve(SchoolTime::class)->zone())->toDateString();
    }

    /** Whether the session's end time has passed in the school's time zone. */
    public function hasEnded(): bool
    {
        return $this->test_date->toDateString().' '.$this->ends_at <= now(resolve(SchoolTime::class)->zone())->format('Y-m-d H:i');
    }

    /** Whether the test is going on now, in the school's time zone. */
    public function isRunning(): bool
    {
        return ! $this->hasEnded()
            && $this->test_date->toDateString().' '.$this->starts_at <= now(resolve(SchoolTime::class)->zone())->format('Y-m-d H:i');
    }

    /** Whether the session is for the wave (sessions without a wave are for every wave). */
    public function isForWave(?int $waveId): bool
    {
        return $this->wave_id === null || $this->wave_id === $waveId;
    }

    public function auditSensitiveAttributes(): array
    {
        return [];
    }

    public function auditExcludedAttributes(): array
    {
        return [];
    }

    /**
     * Sessions that take new seats.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Sessions on or after the date (`Y-m-d` or a date value).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function from(Builder $query, CarbonInterface|string $date): void
    {
        $query->whereDate('test_date', '>=', $date instanceof CarbonInterface ? $date->toDateString() : $date);
    }

    /**
     * Sessions from today on, today taken in the school's time zone ("past" means before today, D-064).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function upcoming(Builder $query): void
    {
        $query->whereDate('test_date', '>=', now(resolve(SchoolTime::class)->zone())->toDateString());
    }

    /**
     * Time order: date, start time, then id.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->oldest('test_date')->oldest('starts_at')->orderBy('id');
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'academic_year_id' => 'integer',
            'wave_id' => 'integer',
            'test_date' => 'date:Y-m-d',
            'starts_at' => ClockTime::class,
            'ends_at' => ClockTime::class,
            'room_id' => 'integer',
            'quota' => 'integer',
            'is_active' => 'boolean',
            'assignments_count' => 'integer',
        ];
    }
}
