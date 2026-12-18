<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Pengaturan\Enums\DocumentDue;
use App\Modules\Pengaturan\Enums\DocumentKind;
use App\Modules\Pengaturan\Models\DocumentType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Override;

/**
 * Document types (tests). Default: an optional upload in the form, due at registration.
 *
 * @extends Factory<DocumentType>
 */
class DocumentTypeFactory extends Factory
{
    #[Override]
    protected $model = DocumentType::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'dokumen-'.fake()->unique()->numberBetween(1, 99999),
            'name' => 'Dokumen Contoh',
            'name_en' => 'Sample document',
            'is_required' => false,
            'may_follow' => false,
            'max_size_kb' => 2048,
            'extensions' => 'jpg,jpeg,png,pdf',
            'template_enabled' => false,
            'kind' => DocumentKind::Upload,
            'in_form' => true,
            'due_self' => DocumentDue::Registration,
            'due_assisted' => DocumentDue::Registration,
            'show_on_card' => false,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }

    public function paper(): static
    {
        return $this->state(['kind' => DocumentKind::Paper, 'in_form' => false, 'show_on_card' => false]);
    }
}
