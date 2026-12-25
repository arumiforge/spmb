<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Pengumuman\Models\ResultOutcome;
use Illuminate\Database\Eloquent\Factories\Factory;
use Override;

/**
 * Result outcomes (tests) beside the three every school starts with. Default: not placed.
 *
 * @extends Factory<ResultOutcome>
 */
class ResultOutcomeFactory extends Factory
{
    #[Override]
    protected $model = ResultOutcome::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(1, 30000);

        return [
            'code' => 'hasil-'.$number,
            'label' => ['id' => 'Hasil '.$number],
            'is_placed' => false,
            'sort_order' => 100,
            'is_active' => true,
        ];
    }

    public function placed(): static
    {
        return $this->state(['is_placed' => true]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
