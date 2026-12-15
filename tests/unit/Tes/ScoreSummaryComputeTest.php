<?php

declare(strict_types=1);

namespace Tests\Unit\Tes;

use CodeIgniter\Test\CIUnitTestCase;
use Modules\Tes\Services\ScoreSummary;

/**
 * @internal
 */
final class ScoreSummaryComputeTest extends CIUnitTestCase
{
    /**
     * @return list<array<string, mixed>>
     */
    private function components(): array
    {
        return [
            ['id' => 1, 'kind' => 'score', 'weight' => '2.00'],
            ['id' => 2, 'kind' => 'score', 'weight' => '1.00'],
            ['id' => 3, 'kind' => 'score', 'weight' => null],
            ['id' => 4, 'kind' => 'grade', 'weight' => null],
        ];
    }

    public function testTotalsUseOnlyScoresAndWeightedAverageStaysOnScale(): void
    {
        $results = [
            1 => ['score' => '80.00', 'status' => 'draft'],
            2 => ['score' => '50.00', 'status' => 'approved'],
            3 => ['score' => '10.00', 'status' => 'published'],
            4 => ['score' => null, 'grade' => 'A', 'status' => 'published'],
        ];

        $out = ScoreSummary::compute($this->components(), $results);

        $this->assertSame('140.00', $out['total']);
        $this->assertSame('70.00', $out['weighted_total']); // (80×2 + 50×1) ÷ 3
        $this->assertSame('draft', $out['status']);
    }

    public function testStatusFollowsTheLeastAdvancedComponent(): void
    {
        $all = static fn (string $status): array => [
            1 => ['score' => '1', 'status' => $status],
            2 => ['score' => '1', 'status' => $status],
            3 => ['score' => '1', 'status' => $status],
            4 => ['score' => null, 'status' => $status],
        ];

        $this->assertSame('approved', ScoreSummary::compute($this->components(), $all('approved'))['status']);
        $this->assertSame('published', ScoreSummary::compute($this->components(), $all('published'))['status']);

        $mixed    = $all('published');
        $mixed[2] = ['score' => '1', 'status' => 'approved'];
        $this->assertSame('approved', ScoreSummary::compute($this->components(), $mixed)['status']);

        $missing = $all('published');
        unset($missing[4]);
        $this->assertSame('draft', ScoreSummary::compute($this->components(), $missing)['status']);
    }

    public function testNothingEnteredGivesNullTotalsAndDraft(): void
    {
        $out = ScoreSummary::compute($this->components(), []);

        $this->assertNull($out['total']);
        $this->assertNull($out['weighted_total']);
        $this->assertSame('draft', $out['status']);
        $this->assertSame('draft', ScoreSummary::compute([], [])['status']);
    }
}
