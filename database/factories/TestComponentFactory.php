<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Tes\Enums\ComponentKind;
use App\Modules\Tes\Models\TestComponent;
use Illuminate\Database\Eloquent\Factories\Factory;
use Override;

/**
 * Test components (tests). Default: a number from 0 to 100 without a weight, in a new year; use forYear().
 *
 * @extends Factory<TestComponent>
 */
class TestComponentFactory extends Factory
{
    #[Override]
    protected $model = TestComponent::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(1, 30000);

        return [
            'academic_year_id' => AcademicYear::factory(),
            'code' => 'komponen-'.$number,
            'name' => 'Komponen '.$number,
            'kind' => ComponentKind::Score,
            'min_score' => '0',
            'max_score' => '100',
            'weight' => null,
            'grade_options' => null,
            'sort_order' => 10,
            'is_active' => true,
        ];
    }

    public function forYear(int $academicYearId): static
    {
        return $this->state(['academic_year_id' => $academicYearId]);
    }

    public function weight(?string $weight): static
    {
        return $this->state(['weight' => $weight]);
    }

    public function grade(string ...$options): static
    {
        return $this->state([
            'kind' => ComponentKind::Grade,
            'min_score' => null,
            'max_score' => null,
            'weight' => null,
            'grade_options' => $options === [] ? ['A', 'B', 'C', 'D'] : array_values($options),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
