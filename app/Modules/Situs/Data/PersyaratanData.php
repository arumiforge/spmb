<?php

declare(strict_types=1);

namespace App\Modules\Situs\Data;

use App\Modules\Pengaturan\Forms\StandardFlow;
use App\Modules\Pengaturan\Models\ClassStatement;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Modules\Situs\Support\Chrome\SettingReader;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Content of the public page "Persyaratan" (D-235): open classes with their statements, the statements for every
 * class, the documents to prepare and the stages of the registration flow. Three queries plus the flow.
 * `intro` is the school's own introduction (`site.requirements.intro`, D-264); null shows the standard text.
 */
#[TypeScript]
final class PersyaratanData extends Data
{
    /**
     * @param  list<PersyaratanClassData>  $classes
     * @param  list<PersyaratanStatementData>  $statements  statements for every class
     * @param  list<PersyaratanDocumentData>  $documents
     * @param  list<string>  $steps  enabled flow stages, in order
     */
    public function __construct(
        public ?string $intro,
        public array $classes,
        public array $statements,
        public array $documents,
        #[LiteralTypeScriptType("Array<'registration' | 'documents' | 'test' | 'interview' | 'announcement' | 'reregistration'>")]
        public array $steps,
    ) {}

    public static function current(): self
    {
        $classes = ClassType::query()->active()->ordered()->get();
        $byClass = [];
        $common = [];

        foreach (ClassStatement::query()->active()->ordered()->get() as $statement) {
            $data = PersyaratanStatementData::fromModel($statement);

            if ($statement->class_type_id === null) {
                $common[] = $data;
            } else {
                $byClass[$statement->class_type_id][] = $data;
            }
        }

        $documents = [];

        foreach (DocumentType::query()->active()->ordered()->get() as $type) {
            $data = PersyaratanDocumentData::fromModel($type);

            if ($data instanceof PersyaratanDocumentData) {
                $documents[] = $data;
            }
        }

        $steps = [];

        foreach (StandardFlow::current()['stages'] as $stage) {
            if ($stage['enabled']) {
                $steps[] = $stage['key'];
            }
        }

        return new self(
            intro: resolve(SettingReader::class)->translated('site.requirements.intro') ?: null,
            classes: array_values($classes->map(
                static fn (ClassType $class): PersyaratanClassData => PersyaratanClassData::fromModel($class, $byClass[$class->id] ?? []),
            )->all()),
            statements: $common,
            documents: $documents,
            steps: $steps,
        );
    }
}
