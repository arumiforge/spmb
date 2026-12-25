<?php

declare(strict_types=1);

namespace App\Modules\Tes\Scores;

use App\Modules\Tes\Models\TestComponent;
use App\Modules\Tes\Models\TestResult;
use Illuminate\Container\Attributes\Bind;

/**
 * Turns an applicant's test values into totals (D-155, D-272), chosen by the school setting `scores.formula.strategy`.
 * `weighted_average` is the only strategy so far (WeightedAverage); a school-specific one (D-169 layer 4) would be
 * bound here through a selector reading that setting. The status of the totals and who may see them are not part of a
 * formula (ScoreSummaries).
 */
#[Bind(WeightedAverage::class)]
interface ScoreFormula
{
    /**
     * @param  iterable<TestComponent>  $components  the active components of the applicant's year
     * @param  array<int, TestResult>  $results  the applicant's results by component id (a result may be missing or empty)
     */
    public function totals(iterable $components, array $results): ScoreTotals;
}
