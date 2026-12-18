<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Models;

use App\Modules\Pengaturan\Enums\AcademicYearStatus;
use App\Platform\Audit\Concerns\AuditsChanges;
use App\Platform\Audit\Contracts\Auditable;
use Database\Factories\AcademicYearFactory;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;

/**
 * An academic year (D-224): `code` `YYYY/YYYY`, at most one current year. Changed only through the Pengaturan
 * actions; every change is audited.
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property Carbon|null $starts_on
 * @property Carbon|null $ends_on
 * @property AcademicYearStatus $status
 * @property bool $is_current
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, RegistrationWave> $waves
 */
#[Connection('tenant')]
#[Table(name: 'academic_years')]
#[Fillable(['code', 'name', 'starts_on', 'ends_on', 'status', 'is_current'])]
#[UseFactory(AcademicYearFactory::class)]
final class AcademicYear extends Model implements Auditable
{
    use AuditsChanges;

    /** @use HasFactory<AcademicYearFactory> */
    use HasFactory;

    /** The current academic year, if one is set. */
    public static function current(): ?self
    {
        return self::query()->where('is_current', true)->first();
    }

    /** The first year of `code` (`2027` for `2027/2028`). */
    public function startYear(): int
    {
        return (int) substr($this->code, 0, 4);
    }

    /**
     * @return HasMany<RegistrationWave, $this>
     */
    public function waves(): HasMany
    {
        return $this->hasMany(RegistrationWave::class);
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
    protected function ordered(Builder $query): void
    {
        $query->orderByDesc('code');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'status' => AcademicYearStatus::class,
            'is_current' => 'boolean',
        ];
    }
}
