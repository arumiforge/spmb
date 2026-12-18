<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Models;

use App\Modules\Referensi\Enums\RegionLevel;
use Illuminate\Database\Eloquent\Attributes\Table;
use Override;

/**
 * An administrative region (D-111, D-211), read-only.
 *
 * @property string $code
 * @property string|null $parent_code
 * @property RegionLevel $level
 * @property string $name
 * @property string $search_name
 * @property string $version
 */
#[Table(name: 'regions', key: 'code', keyType: 'string', incrementing: false, timestamps: false)]
final class Region extends ReferenceModel
{
    #[Override]
    protected function casts(): array
    {
        return [
            'level' => RegionLevel::class,
        ];
    }
}
