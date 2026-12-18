<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Data;

use App\Modules\Referensi\Models\OriginSchoolLocal;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One row of the school's own list of origin schools (page `Referensi/Sekolah`). */
#[TypeScript]
final class OriginSchoolData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public ?string $npsn,
        #[LiteralTypeScriptType("'sd' | 'mi' | 'sdlb' | 'paket_a' | 'lainnya'")]
        public string $level,
        public string $levelLabel,
        #[LiteralTypeScriptType("'negeri' | 'swasta' | null")]
        public ?string $status,
        public ?string $statusLabel,
        public ?string $provinceCode,
        public ?string $regencyCode,
        public ?string $districtCode,
        public ?string $villageCode,
        public ?string $provinceName,
        public ?string $regencyName,
        public ?string $districtName,
        public ?string $villageName,
        public bool $isActive,
    ) {}

    public static function fromModel(OriginSchoolLocal $school): self
    {
        return new self(
            id: $school->id,
            name: $school->name,
            npsn: $school->npsn,
            level: $school->level->value,
            levelLabel: $school->level->label(),
            status: $school->status?->value,
            statusLabel: $school->status?->label(),
            provinceCode: $school->province_code,
            regencyCode: $school->regency_code,
            districtCode: $school->district_code,
            villageCode: $school->village_code,
            provinceName: $school->province_name,
            regencyName: $school->regency_name,
            districtName: $school->district_name,
            villageName: $school->village_name,
            isActive: $school->is_active,
        );
    }
}
