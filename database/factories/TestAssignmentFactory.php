<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestSession;
use Illuminate\Database\Eloquent\Factories\Factory;
use Override;

/**
 * Test seats (tests only; the app places seats through SeatService). The registration must be given, e.g.
 * `TestAssignment::factory()->for($registration)->create()`. Default: seat 1, pending, in a new session.
 *
 * @extends Factory<TestAssignment>
 */
class TestAssignmentFactory extends Factory
{
    #[Override]
    protected $model = TestAssignment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'session_id' => TestSession::factory(),
            'seat_number' => 1,
            'status' => AssignmentStatus::Pending,
            'attended_at' => null,
            'recorded_by' => null,
            'assigned_by' => null,
        ];
    }

    public function status(AssignmentStatus $status): static
    {
        return $this->state(['status' => $status]);
    }
}
