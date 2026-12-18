<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Data;

use App\Modules\Pengaturan\Models\AcademicYear;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One academic year (Pengaturan pages, D-224). Dates as `Y-m-d`. */
#[TypeScript]
final class AcademicYearData extends Data
{
    public function __construct(
        public int $id,
        public string $code,
        public string $name,
        public ?string $startsOn,
        public ?string $endsOn,
        #[LiteralTypeScriptType("'draft' | 'active' | 'archived'")]
        public string $status,
        public string $statusLabel,
        public bool $isCurrent,
    ) {}

    public static function fromModel(AcademicYear $year): self
    {
        return new self(
            id: $year->id,
            code: $year->code,
            name: $year->name,
            startsOn: $year->starts_on?->format('Y-m-d'),
            endsOn: $year->ends_on?->format('Y-m-d'),
            status: $year->status->value,
            statusLabel: $year->status->label(),
            isCurrent: $year->is_current,
        );
    }
}
