<?php

declare(strict_types=1);

namespace App\Modules\Situs\Data;

use App\Modules\Pengaturan\Enums\DocumentDue;
use App\Modules\Pengaturan\Models\DocumentType;
use Illuminate\Support\Facades\Route;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One document an applicant gives (public page "Persyaratan"), in the visitor's language. `due` is when it is asked
 * for: on the form when the applicant registers alone, otherwise when staff help. `exampleUrl` stays null until the
 * public download of example files (R11) is there.
 */
#[TypeScript]
final class PersyaratanDocumentData extends Data
{
    /** Public route of an example file (R11); the link shows only once it exists. */
    public const string EXAMPLE_ROUTE = 'berkas.contoh';

    /**
     * @param  list<string>  $extensions
     */
    public function __construct(
        public string $code,
        public string $name,
        public ?string $description,
        public bool $required,
        #[LiteralTypeScriptType("'upload' | 'paper'")]
        public string $kind,
        #[LiteralTypeScriptType("'registration' | 'reregistration'")]
        public string $due,
        public array $extensions,
        public int $maxSizeKb,
        public ?string $exampleUrl,
        public ?string $exampleLabel,
    ) {}

    /** Null when the document is never asked for. */
    public static function fromModel(DocumentType $type): ?self
    {
        $due = $type->due_self === DocumentDue::None ? $type->due_assisted : $type->due_self;

        if ($due === DocumentDue::None) {
            return null;
        }

        $description = trim((string) $type->translated('description'));
        $hasExample = $type->template_enabled && $type->template_path !== null && Route::has(self::EXAMPLE_ROUTE);
        $label = trim((string) $type->translated('template_label'));

        return new self(
            code: $type->code,
            name: (string) $type->translated('name'),
            description: $description === '' ? null : $description,
            required: $type->is_required,
            kind: $type->kind->value,
            due: $due->value,
            extensions: $type->extensionList(),
            maxSizeKb: $type->max_size_kb,
            exampleUrl: $hasExample ? route(self::EXAMPLE_ROUTE, ['documentType' => $type->id], false) : null,
            exampleLabel: $hasExample && $label !== '' ? $label : null,
        );
    }
}
