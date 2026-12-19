<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Data;

use App\Modules\Pengaturan\Models\ClassType;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One class an applicant can choose (Pengaturan pages, D-115, D-224). */
#[TypeScript]
final class ClassTypeData extends Data
{
    public function __construct(
        public int $id,
        public int $code,
        public string $name,
        public ?string $nameEn,
        public ?string $nameAr,
        public ?string $description,
        public ?string $descriptionEn,
        public ?string $descriptionAr,
        public bool $isActive,
        public int $sortOrder,
        public ?int $quota,
    ) {}

    public static function fromModel(ClassType $class): self
    {
        return new self(
            id: $class->id,
            code: $class->code,
            name: $class->name,
            nameEn: $class->name_en,
            nameAr: $class->name_ar,
            description: $class->description,
            descriptionEn: $class->description_en,
            descriptionAr: $class->description_ar,
            isActive: $class->is_active,
            sortOrder: $class->sort_order,
            quota: $class->quota,
        );
    }
}
