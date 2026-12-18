<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Pengaturan\Enums\AcademicYearStatus;
use App\Modules\Pengaturan\Models\AcademicYear;
use Illuminate\Database\Eloquent\Factories\Factory;
use Override;

/**
 * Academic years (tests). Default: a draft year with a unique code; use current() or forStartYear().
 *
 * @extends Factory<AcademicYear>
 */
class AcademicYearFactory extends Factory
{
    #[Override]
    protected $model = AcademicYear::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = fake()->unique()->numberBetween(2030, 2999);

        return [
            'code' => sprintf('%d/%d', $start, $start + 1),
            'name' => sprintf('Tahun Ajaran %d/%d', $start, $start + 1),
            'starts_on' => sprintf('%d-07-01', $start),
            'ends_on' => sprintf('%d-06-30', $start + 1),
            'status' => AcademicYearStatus::Draft,
            'is_current' => false,
        ];
    }

    public function forStartYear(int $start): static
    {
        return $this->state([
            'code' => sprintf('%d/%d', $start, $start + 1),
            'name' => sprintf('Tahun Ajaran %d/%d', $start, $start + 1),
            'starts_on' => sprintf('%d-07-01', $start),
            'ends_on' => sprintf('%d-06-30', $start + 1),
        ]);
    }

    public function current(): static
    {
        return $this->state(['status' => AcademicYearStatus::Active, 'is_current' => true]);
    }
}
