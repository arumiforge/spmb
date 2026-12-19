<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Tes\Models\TestRoom;
use App\Modules\Tes\Models\TestSession;
use Illuminate\Database\Eloquent\Factories\Factory;
use Override;

/**
 * Test sessions (tests). Default: an active session tomorrow 08:00–10:00 for every wave in a new room, quota 20.
 *
 * @extends Factory<TestSession>
 */
class TestSessionFactory extends Factory
{
    #[Override]
    protected $model = TestSession::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'academic_year_id' => AcademicYear::factory(),
            'wave_id' => null,
            'test_date' => now()->addDay()->toDateString(),
            'starts_at' => '08:00',
            'ends_at' => '10:00',
            'room_id' => TestRoom::factory(),
            'quota' => 20,
            'label' => 'Sesi 1',
            'is_active' => true,
            'notes' => null,
        ];
    }

    /** A session of the wave's academic year, for that wave only. */
    public function forWave(RegistrationWave $wave): static
    {
        return $this->state(['academic_year_id' => $wave->academic_year_id, 'wave_id' => $wave->id]);
    }

    /** A session of the wave's academic year, for every wave. */
    public function forYearOf(RegistrationWave $wave): static
    {
        return $this->state(['academic_year_id' => $wave->academic_year_id, 'wave_id' => null]);
    }

    public function on(string $date, string $startsAt = '08:00', string $endsAt = '10:00'): static
    {
        return $this->state(['test_date' => $date, 'starts_at' => $startsAt, 'ends_at' => $endsAt]);
    }

    public function quota(int $quota): static
    {
        return $this->state(['quota' => $quota]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
