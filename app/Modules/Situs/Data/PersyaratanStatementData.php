<?php

declare(strict_types=1);

namespace App\Modules\Situs\Data;

use App\Modules\Pengaturan\Models\ClassStatement;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One statement an applicant agrees to (public page "Persyaratan"), in the visitor's language. */
#[TypeScript]
final class PersyaratanStatementData extends Data
{
    public function __construct(
        public string $text,
        public bool $required,
    ) {}

    public static function fromModel(ClassStatement $statement): self
    {
        return new self(text: (string) $statement->translated('text'), required: $statement->is_required);
    }
}
