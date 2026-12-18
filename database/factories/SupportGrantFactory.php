<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Central\Support\Models\SupportGrant;
use Illuminate\Database\Eloquent\Factories\Factory;
use LogicException;
use Override;

/**
 * Support grants (tests). Default: active for one day from now, role Admin Sekolah; pass `school_id` (or use
 * forSchool()) for a test school.
 *
 * @extends Factory<SupportGrant>
 */
class SupportGrantFactory extends Factory
{
    #[Override]
    protected $model = SupportGrant::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => static function (): string {
                $school = School::current();

                return $school instanceof School ? $school->id : throw new LogicException('Pass school_id or make a school current.');
            },
            'granted_by_user_id' => 1,
            'granted_by_name' => fake()->name(),
            'role' => SchoolRole::AdminSekolah,
            'starts_at' => now()->subMinute(),
            'until' => now()->addDay(),
        ];
    }

    public function forSchool(School $school): static
    {
        return $this->state(fn (array $attributes): array => ['school_id' => $school->id]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'starts_at' => now()->subDays(2),
            'until' => now()->subDay(),
        ]);
    }

    public function ended(): static
    {
        return $this->state(fn (array $attributes): array => [
            'ended_at' => now(),
            'ended_by' => 'test',
        ]);
    }
}
