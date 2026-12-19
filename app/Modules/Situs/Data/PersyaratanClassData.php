<?php

declare(strict_types=1);

namespace App\Modules\Situs\Data;

use App\Modules\Pengaturan\Models\ClassType;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One open class with its own statements (public page "Persyaratan"), in the visitor's language. */
#[TypeScript]
final class PersyaratanClassData extends Data
{
    /**
     * @param  list<PersyaratanStatementData>  $statements  statements of this class only (those for every class sit on the page)
     */
    public function __construct(
        public int $code,
        public string $name,
        public ?string $description,
        public array $statements,
    ) {}

    /**
     * @param  list<PersyaratanStatementData>  $statements
     */
    public static function fromModel(ClassType $class, array $statements): self
    {
        $description = trim((string) $class->translated('description'));

        return new self(
            code: $class->code,
            name: (string) $class->translated('name'),
            description: $description === '' ? null : $description,
            statements: $statements,
        );
    }
}
