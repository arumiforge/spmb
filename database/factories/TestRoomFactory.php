<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Tes\Models\TestRoom;
use Illuminate\Database\Eloquent\Factories\Factory;
use Override;

/**
 * Test rooms (tests). Default: an active room for 20.
 *
 * @extends Factory<TestRoom>
 */
class TestRoomFactory extends Factory
{
    #[Override]
    protected $model = TestRoom::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(1, 999);

        return [
            'name' => 'Ruang '.$number,
            'capacity' => 20,
            'location' => 'Gedung A, lantai 1',
            'sort_order' => $number,
            'is_active' => true,
        ];
    }

    public function capacity(int $capacity): static
    {
        return $this->state(['capacity' => $capacity]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
