<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Data;

use Spatie\LaravelData\Data;

/** Province → regency → district (→ village) of an origin school, codes and names from the reference list. */
final class RegionPathData extends Data
{
    public function __construct(
        public string $provinceCode,
        public string $provinceName,
        public string $regencyCode,
        public string $regencyName,
        public string $districtCode,
        public string $districtName,
        public ?string $villageCode = null,
        public ?string $villageName = null,
    ) {}
}
