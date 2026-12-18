<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Models;

use App\Modules\Pengaturan\Enums\QuotaMode;
use App\Modules\Pengaturan\Enums\WaveStatus;
use App\Modules\Pengaturan\Models\Concerns\TranslatesColumns;
use App\Platform\Audit\Concerns\AuditsChanges;
use App\Platform\Audit\Contracts\Auditable;
use Carbon\CarbonInterface;
use Database\Factories\RegistrationWaveFactory;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Override;

/**
 * A registration wave of an academic year (D-121, D-224). `number` 1–9 is the `{G}` token (D-226). Times are UTC
 * instants (entered and shown in the school's time zone, App\Modules\Pengaturan\Support\SchoolTime).
 *
 * @property int $id
 * @property int $academic_year_id
 * @property int $number
 * @property string $name
 * @property string|null $name_en
 * @property string|null $name_ar
 * @property Carbon $opens_at
 * @property Carbon $closes_at
 * @property int|null $quota
 * @property QuotaMode $quota_mode
 * @property int|null $online_quota
 * @property Carbon|null $announcement_at
 * @property Carbon|null $reregistration_starts_at
 * @property Carbon|null $reregistration_ends_at
 * @property bool $test_schedule_pending
 * @property string|null $description
 * @property string|null $description_en
 * @property string|null $description_ar
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read AcademicYear $academicYear required foreign key
 */
#[Connection('tenant')]
#[Table(name: 'registration_waves')]
#[Fillable([
    'academic_year_id', 'number', 'name', 'name_en', 'name_ar', 'opens_at', 'closes_at', 'quota', 'quota_mode',
    'online_quota', 'announcement_at', 'reregistration_starts_at', 'reregistration_ends_at', 'test_schedule_pending',
    'description', 'description_en', 'description_ar', 'is_active',
])]
#[UseFactory(RegistrationWaveFactory::class)]
final class RegistrationWave extends Model implements Auditable
{
    use AuditsChanges;

    /** @use HasFactory<RegistrationWaveFactory> */
    use HasFactory;

    use SoftDeletes;
    use TranslatesColumns;

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * Derived status (D-121): not open yet before `opens_at`; open from `opens_at` to `closes_at` while switched on
     * and not full (`$full`, counted by the Pendaftaran module); closed when switched off or full in that time, and
     * after closing until the last of `announcement_at` and `reregistration_ends_at` has passed; finished after that.
     * Times are instants, so the comparison does not depend on the school's time zone.
     */
    public function status(?CarbonInterface $now = null, bool $full = false): WaveStatus
    {
        $now ??= now();

        if ($now->lt($this->opens_at)) {
            return WaveStatus::NotOpen;
        }

        if ($now->lte($this->closes_at)) {
            return $this->is_active && ! $full ? WaveStatus::Open : WaveStatus::Closed;
        }

        $later = array_filter([$this->announcement_at, $this->reregistration_ends_at]);
        $last = $later === [] ? null : max($later);

        return $last !== null && $now->lte($last) ? WaveStatus::Closed : WaveStatus::Finished;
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
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->oldest('opens_at')->orderBy('number');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'academic_year_id' => 'integer',
            'number' => 'integer',
            'opens_at' => 'datetime',
            'closes_at' => 'datetime',
            'quota' => 'integer',
            'quota_mode' => QuotaMode::class,
            'online_quota' => 'integer',
            'announcement_at' => 'datetime',
            'reregistration_starts_at' => 'datetime',
            'reregistration_ends_at' => 'datetime',
            'test_schedule_pending' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
