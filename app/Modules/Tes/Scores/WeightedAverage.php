<?php

declare(strict_types=1);

namespace App\Modules\Tes\Scores;

use App\Modules\Tes\Enums\ComponentKind;
use Override;

/**
 * Total = sum of the numbers; weighted total = sum(score × weight) ÷ sum(weight) over the components that have a weight
 * and a value (D-155). Choices such as A, B, C never count. Stateless (Octane-safe).
 */
final readonly class WeightedAverage implements ScoreFormula
{
    #[Override]
    public function totals(iterable $components, array $results): ScoreTotals
    {
        $total = null;
        $weighted = 0;
        $weights = 0;

        foreach ($components as $component) {
            $score = ($results[$component->id] ?? null)?->score;

            if ($component->kind !== ComponentKind::Score || $score === null) {
                continue;
            }

            $value = Decimal::stored($score);
            $total = ($total ?? 0) + $value;

            if ($component->weight !== null) {
                $weight = Decimal::stored($component->weight);
                $weighted += $value * $weight;
                $weights += $weight;
            }
        }

        return new ScoreTotals(
            $total === null ? null : Decimal::db($total),
            $weights > 0 ? Decimal::db(Decimal::divide($weighted, $weights)) : null,
        );
    }
}
