<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Data;

use App\Modules\Pengaturan\Models\DocumentType;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One document type (Pengaturan pages, D-118). `templatePath` is the stored path on the school disk, if any. */
#[TypeScript]
final class DocumentTypeData extends Data
{
    /**
     * @param  list<string>  $extensions  accepted file extensions, e.g. ["jpg", "png", "pdf"]
     */
    public function __construct(
        public int $id,
        public string $code,
        public string $name,
        public ?string $nameEn,
        public ?string $nameAr,
        public ?string $description,
        public ?string $descriptionEn,
        public ?string $descriptionAr,
        public bool $isRequired,
        public bool $mayFollow,
        public int $maxSizeKb,
        public array $extensions,
        public ?string $templatePath,
        public ?string $templateName,
        public bool $templateEnabled,
        public ?string $templateLabel,
        public ?string $templateLabelEn,
        public ?string $templateLabelAr,
        #[LiteralTypeScriptType("'upload' | 'paper'")]
        public string $kind,
        public string $kindLabel,
        public bool $inForm,
        #[LiteralTypeScriptType("'registration' | 'reregistration' | 'none'")]
        public string $dueSelf,
        #[LiteralTypeScriptType("'registration' | 'reregistration' | 'none'")]
        public string $dueAssisted,
        public bool $showOnCard,
        public int $sortOrder,
        public bool $isActive,
    ) {}

    public static function fromModel(DocumentType $type): self
    {
        return new self(
            id: $type->id,
            code: $type->code,
            name: $type->name,
            nameEn: $type->name_en,
            nameAr: $type->name_ar,
            description: $type->description,
            descriptionEn: $type->description_en,
            descriptionAr: $type->description_ar,
            isRequired: $type->is_required,
            mayFollow: $type->may_follow,
            maxSizeKb: $type->max_size_kb,
            extensions: $type->extensionList(),
            templatePath: $type->template_path,
            templateName: $type->template_name,
            templateEnabled: $type->template_enabled,
            templateLabel: $type->template_label,
            templateLabelEn: $type->template_label_en,
            templateLabelAr: $type->template_label_ar,
            kind: $type->kind->value,
            kindLabel: $type->kind->label(),
            inForm: $type->in_form,
            dueSelf: $type->due_self->value,
            dueAssisted: $type->due_assisted->value,
            showOnCard: $type->show_on_card,
            sortOrder: $type->sort_order,
            isActive: $type->is_active,
        );
    }
}
