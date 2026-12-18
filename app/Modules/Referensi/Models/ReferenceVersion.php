<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Override;

/**
 * Which version of a bundled reference list is loaded (`wilayah`, `sekolah-sd-mi`), read-only.
 *
 * @property int $id
 * @property string $dataset
 * @property string $version
 * @property CarbonImmutable|null $imported_at
 */
#[Table(name: 'reference_versions')]
final class ReferenceVersion extends ReferenceModel
{
    #[Override]
    protected function casts(): array
    {
        return [
            'imported_at' => 'immutable_datetime',
        ];
    }
}
