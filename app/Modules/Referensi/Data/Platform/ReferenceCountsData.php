<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Data\Platform;

use Spatie\LaravelData\Data;

/** Row counts of the reference database: regions per level, schools per level, and schools no longer active. */
final class ReferenceCountsData extends Data
{
    /**
     * @param  list<LevelCountData>  $regions
     * @param  list<LevelCountData>  $schools
     */
    public function __construct(
        public array $regions,
        public array $schools,
        public int $inactiveSchools,
    ) {}
}
