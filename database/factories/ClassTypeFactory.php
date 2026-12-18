<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Pengaturan\Models\ClassType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Override;

/**
 * Class types (tests). Default: an active class with a unique one-digit code.
 *
 * @extends Factory<ClassType>
 */
class ClassTypeFactory extends Factory
{
    #[Override]
    protected $model = ClassType::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $code = fake()->unique()->numberBetween(0, 9);

        return [
            'code' => $code,
            'name' => 'Kelas '.$code,
            'name_en' => 'Class '.$code,
            'name_ar' => null,
            'description' => null,
            'is_active' => true,
            'sort_order' => $code,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
