<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Tes\Enums\ScheduleChangeKind;
use App\Modules\Tes\Models\TestScheduleChange;
use Illuminate\Database\Eloquent\Factories\Factory;
use Override;

/**
 * Test seat change rows (tests only; the app writes them through SeatService). The registration must be given, e.g.
 * `TestScheduleChange::factory()->for($registration)->create()`. Default: an automatic allocation without sessions.
 *
 * @extends Factory<TestScheduleChange>
 */
class TestScheduleChangeFactory extends Factory
{
    #[Override]
    protected $model = TestScheduleChange::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'from_session_id' => null,
            'to_session_id' => null,
            'kind' => ScheduleChangeKind::Allocated,
            'reason' => null,
            'changed_by' => null,
        ];
    }
}
