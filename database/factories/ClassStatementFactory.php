<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Pengaturan\Models\ClassStatement;
use App\Modules\Pengaturan\Models\ClassType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Override;

/**
 * Class statements (tests). Default: a required statement for every class (`class_type_id` NULL); use forClass().
 *
 * @extends Factory<ClassStatement>
 */
class ClassStatementFactory extends Factory
{
    #[Override]
    protected $model = ClassStatement::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'class_type_id' => null,
            'code' => 'pernyataan-'.fake()->unique()->numberBetween(1, 99999),
            'text' => 'Saya bersedia mengikuti aturan kelas.',
            'text_en' => 'I agree to follow the class rules.',
            'version' => 1,
            'is_required' => true,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    public function forClass(ClassType $class): static
    {
        return $this->state(['class_type_id' => $class->id]);
    }
}
