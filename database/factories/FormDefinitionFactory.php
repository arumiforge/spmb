<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Pengaturan\Enums\FormStatus;
use App\Modules\Pengaturan\Forms\StandardForm;
use App\Modules\Pengaturan\Models\FormDefinition;
use Illuminate\Database\Eloquent\Factories\Factory;
use Override;

/**
 * Applicant form versions (tests). Default: the standard form as the published version 1.
 *
 * @extends Factory<FormDefinition>
 */
class FormDefinitionFactory extends Factory
{
    #[Override]
    protected $model = FormDefinition::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'version' => 1,
            'status' => FormStatus::Published,
            'definition' => StandardForm::definition(),
            'published_at' => now(),
            'published_by' => null,
        ];
    }

    public function draft(int $version = 2): static
    {
        return $this->state(['version' => $version, 'status' => FormStatus::Draft, 'published_at' => null]);
    }

    public function archived(int $version = 1): static
    {
        return $this->state(['version' => $version, 'status' => FormStatus::Archived]);
    }
}
