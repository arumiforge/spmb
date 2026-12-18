<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Data\Platform;

use App\Modules\Referensi\Search\ReferenceSchoolSearch;
use App\Modules\Referensi\Search\RegionSearch;
use Spatie\LaravelData\Data;

/**
 * Results of the search box of the Platform Admin page: regions (RegionSearch) and national schools
 * (ReferenceSchoolSearch), at most 20 each.
 *
 * @phpstan-import-type RegionResult from RegionSearch
 * @phpstan-import-type ReferenceSchoolResult from ReferenceSchoolSearch
 */
final class ReferenceSearchData extends Data
{
    /**
     * @param  list<RegionResult>  $regions
     * @param  list<ReferenceSchoolResult>  $schools
     */
    public function __construct(
        public string $query,
        public array $regions,
        public array $schools,
    ) {}
}
