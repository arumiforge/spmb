<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Tes\Enums\ResultStatus;
use App\Modules\Tes\Models\TestComponent;
use App\Modules\Tes\Models\TestResult;
use Illuminate\Database\Eloquent\Factories\Factory;
use Override;

/**
 * Test values (tests), written without versions, events or totals; use the services for those. Give the registration
 * with `->for($registration)` and the component with `->for($component, 'component')`.
 *
 * @extends Factory<TestResult>
 */
class TestResultFactory extends Factory
{
    #[Override]
    protected $model = TestResult::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'component_id' => TestComponent::factory(),
            'score' => '80',
            'grade' => null,
            'status' => ResultStatus::Draft,
            'version' => 1,
        ];
    }

    public function score(?string $score): static
    {
        return $this->state(['score' => $score, 'grade' => null]);
    }

    public function grade(string $grade): static
    {
        return $this->state(['score' => null, 'grade' => $grade]);
    }

    public function status(ResultStatus $status): static
    {
        return $this->state([
            'status' => $status,
            'approved_at' => $status === ResultStatus::Draft ? null : now(),
            'published_at' => $status === ResultStatus::Published ? now() : null,
        ]);
    }
}
