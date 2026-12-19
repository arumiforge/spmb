<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Tes\Models\TestHoliday;
use Illuminate\Database\Eloquent\Factories\Factory;
use Override;

/**
 * Test holidays (tests). Default: a day some weeks ahead; use on() for a given date.
 *
 * @extends Factory<TestHoliday>
 */
class TestHolidayFactory extends Factory
{
    #[Override]
    protected $model = TestHoliday::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'date' => now()->addDays(fake()->unique()->numberBetween(30, 400))->toDateString(),
            'note' => 'Libur',
        ];
    }

    public function on(string $date): static
    {
        return $this->state(['date' => $date]);
    }
}
