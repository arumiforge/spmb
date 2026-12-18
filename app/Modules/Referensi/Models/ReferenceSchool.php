<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Models;

use App\Modules\Referensi\Enums\SchoolLevel;
use App\Modules\Referensi\Enums\SchoolStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Override;

/**
 * An SD or MI from the national list (D-057, D-058, D-211), read-only.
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
 * @property string $source
 * @property string $version
 * @property bool $is_active
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Table(name: 'schools_reference')]
final class ReferenceSchool extends ReferenceModel
{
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
