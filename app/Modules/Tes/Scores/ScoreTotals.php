<?php

declare(strict_types=1);

namespace App\Modules\Tes\Scores;

/** What a ScoreFormula makes of one applicant's values: decimals as stored ("87.50"), null when nothing counts. */
final readonly class ScoreTotals
{
    public function __construct(public ?string $total, public ?string $weightedTotal) {}
}
