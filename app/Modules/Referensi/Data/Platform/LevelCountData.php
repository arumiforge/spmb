<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Data\Platform;

use Spatie\LaravelData\Data;

/** Number of reference rows of one level (a region level or a school level), with the level's Indonesian label. */
final class LevelCountData extends Data
{
    public function __construct(
        public string $level,
        public string $label,
        public int $count,
    ) {}
}
