<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Pengaturan\Enums\QuotaMode;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use Illuminate\Database\Eloquent\Factories\Factory;
use Override;

/**
 * Registration waves (tests). Default: wave 1 of a new academic year, open from a day ago for a week, no quota.
 *
 * @extends Factory<RegistrationWave>
 */
class RegistrationWaveFactory extends Factory
{
    #[Override]
    protected $model = RegistrationWave::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'academic_year_id' => AcademicYear::factory(),
            'number' => 1,
            'name' => 'Gelombang 1',
            'name_en' => 'Wave 1',
            'opens_at' => now()->subDay()->startOfMinute(),
            'closes_at' => now()->addWeek()->startOfMinute(),
            'quota' => null,
            'quota_mode' => QuotaMode::None,
            'online_quota' => null,
            'test_schedule_pending' => false,
            'is_active' => true,
        ];
    }

    public function number(int $number): static
    {
        return $this->state(['number' => $number, 'name' => 'Gelombang '.$number, 'name_en' => 'Wave '.$number]);
    }

    public function between(string $opensAt, string $closesAt): static
    {
        return $this->state(['opens_at' => $opensAt, 'closes_at' => $closesAt]);
    }
}
