<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Data;

use App\Modules\Referensi\Enums\SchoolLevel;
use App\Modules\Referensi\Enums\SchoolStatus;
use Spatie\LaravelData\Data;

/**
 * The checked values of the add/edit form (Http\Requests\OriginSchoolRequest): the region codes were found in the
 * reference list with the right parents, and their names come from there, not from the browser.
 */
final class OriginSchoolInput extends Data
{
    public function __construct(
        public string $name,
        public ?string $npsn,
        public SchoolLevel $level,
        public ?SchoolStatus $status,
        public RegionPathData $region,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function attributes(): array
    {
        return [
            'name' => $this->name,
            'npsn' => $this->npsn,
            'level' => $this->level,
            'status' => $this->status,
            'province_code' => $this->region->provinceCode,
            'regency_code' => $this->region->regencyCode,
            'district_code' => $this->region->districtCode,
            'village_code' => $this->region->villageCode,
            'province_name' => $this->region->provinceName,
            'regency_name' => $this->region->regencyName,
            'district_name' => $this->region->districtName,
            'village_name' => $this->region->villageName,
        ];
    }
}
