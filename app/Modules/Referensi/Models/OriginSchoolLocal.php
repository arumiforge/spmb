<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Models;

use App\Modules\Referensi\Enums\SchoolLevel;
use App\Modules\Referensi\Enums\SchoolStatus;
use App\Modules\Referensi\Support\SearchName;
use App\Platform\Audit\Concerns\AuditsChanges;
use App\Platform\Audit\Contracts\Auditable;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * An origin school on the school's own list (D-057, D-211): tenant database, every change audited. `search_name`
 * follows `name` on every save. An NPSN here must not be on the national list (checked by the actions).
 *
 * @property int $id
 * @property string|null $npsn
 * @property string $name
 * @property string $search_name
 * @property SchoolLevel $level
 * @property SchoolStatus|null $status
 * @property string|null $province_code
 * @property string|null $regency_code
 * @property string|null $district_code
 * @property string|null $village_code
 * @property string|null $province_name
 * @property string|null $regency_name
 * @property string|null $district_name
 * @property string|null $village_name
 * @property bool $is_active
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Connection('tenant')]
#[Table(name: 'origin_schools_local')]
#[Fillable([
    'npsn', 'name', 'level', 'status',
    'province_code', 'regency_code', 'district_code', 'village_code',
    'province_name', 'regency_name', 'district_name', 'village_name',
    'is_active',
])]
final class OriginSchoolLocal extends Model implements Auditable
{
    use AuditsChanges;

    public function auditSensitiveAttributes(): array
    {
        return [];
    }

    public function auditExcludedAttributes(): array
    {
        return ['search_name'];
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    #[Override]
    protected static function booted(): void
    {
        self::saving(static function (self $school): void {
            $school->search_name = SearchName::of($school->name);
        });
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'level' => SchoolLevel::class,
            'status' => SchoolStatus::class,
            'is_active' => 'boolean',
        ];
    }
}
