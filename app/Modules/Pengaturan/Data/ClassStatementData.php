<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Data;

use App\Modules\Pengaturan\Models\ClassStatement;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One statement an applicant ticks (Pengaturan pages, D-116); `classTypeId` NULL = every class. */
#[TypeScript]
final class ClassStatementData extends Data
{
    public function __construct(
        public int $id,
        public ?int $classTypeId,
        public string $code,
        public string $text,
        public ?string $textEn,
        public ?string $textAr,
        public int $version,
        public bool $isRequired,
        public bool $isActive,
        public int $sortOrder,
    ) {}

    public static function fromModel(ClassStatement $statement): self
    {
        return new self(
            id: $statement->id,
            classTypeId: $statement->class_type_id,
            code: $statement->code,
            text: $statement->text,
            textEn: $statement->text_en,
            textAr: $statement->text_ar,
            version: $statement->version,
            isRequired: $statement->is_required,
            isActive: $statement->is_active,
            sortOrder: $statement->sort_order,
        );
    }
}
