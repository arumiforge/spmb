<?php

declare(strict_types=1);

use App\Modules\Tes\Enums\ComponentKind;
use App\Modules\Tes\Enums\ResultStatus;
use App\Modules\Tes\Models\TestComponent;
use App\Modules\Tes\Models\TestResult;
use App\Modules\Tes\Scores\Decimal;
use App\Modules\Tes\Scores\ScoreSummaries;
use App\Modules\Tes\Scores\WeightedAverage;

/*
 * The arithmetic of test scores (R15b, D-155, D-272) without a database: typed numbers, totals and the summary status.
 */

function formulaComponent(int $id, ?string $weight, ComponentKind $kind = ComponentKind::Score): TestComponent
{
    return (new TestComponent)->forceFill(['id' => $id, 'kind' => $kind, 'weight' => $weight]);
}

function formulaResult(?string $score, ResultStatus $status, ?string $grade = null): TestResult
{
    return (new TestResult)->forceFill(['score' => $score, 'grade' => $grade, 'status' => $status]);
}

/** @return list<TestComponent> weights 2, 1 and none, and one with choices */
function formulaComponents(): array
{
    return [formulaComponent(1, '2'), formulaComponent(2, '1'), formulaComponent(3, null), formulaComponent(4, null, ComponentKind::Grade)];
}

it('reads what staff type as whole hundredths', function (string $typed, ?int $expected): void {
    expect(Decimal::parse($typed))->toBe($expected);
})->with([
    ['87,5', 8750], ['87.5', 8750], [' 90 ', 9000], ['0', 0], ['-1,25', -125], ['0,05', 5],
    ['87,555', null], ['8 7', null], ['1e2', null], ['', null], ['A', null], ['1.000,5', null], ['٣', null],
]);

it('writes numbers for the database and for people', function (): void {
    expect(Decimal::db(8750))->toBe('87.50')
        ->and(Decimal::db(-5))->toBe('-0.05')
        ->and(Decimal::plain('87.50'))->toBe('87,5')
        ->and(Decimal::plain('90.00'))->toBe('90')
        ->and(Decimal::plain('100'))->toBe('100')
        ->and(Decimal::divide(10, 4))->toBe(3)
        ->and(Decimal::divide(-10, 4))->toBe(-3)
        ->and(Decimal::divide(200, 3))->toBe(67);
});

it('adds the numbers and weighs those that have a weight', function (): void {
    $totals = (new WeightedAverage)->totals(formulaComponents(), [
        1 => formulaResult('80', ResultStatus::Draft),
        2 => formulaResult('50', ResultStatus::Approved),
        3 => formulaResult('10', ResultStatus::Published),
        4 => formulaResult(null, ResultStatus::Published, 'A'),
    ]);

    expect($totals->total)->toBe('140.00')->and($totals->weightedTotal)->toBe('70.00');
});

it('leaves a missing value out of the divisor and knows no total without numbers', function (): void {
    $formula = new WeightedAverage;
    $one = $formula->totals(formulaComponents(), [1 => formulaResult('80', ResultStatus::Draft), 2 => formulaResult(null, ResultStatus::Draft)]);
    $unweighted = $formula->totals(formulaComponents(), [3 => formulaResult('0', ResultStatus::Draft)]);
    $none = $formula->totals(formulaComponents(), [4 => formulaResult(null, ResultStatus::Draft, 'B')]);

    expect([$one->total, $one->weightedTotal])->toBe(['80.00', '80.00'])
        ->and([$unweighted->total, $unweighted->weightedTotal])->toBe(['0.00', null])
        ->and([$none->total, $none->weightedTotal])->toBe([null, null]);
});

it('takes the status of the least advanced component', function (array $statuses, ResultStatus $expected): void {
    $components = [formulaComponent(1, '1'), formulaComponent(2, '1')];
    $results = [];

    foreach ($statuses as $position => $status) {
        $results[$position + 1] = formulaResult('70', $status);
    }

    expect((new ScoreSummaries(new WeightedAverage))->status($components, $results))->toBe($expected);
})->with([
    'all approved' => [[ResultStatus::Approved, ResultStatus::Approved], ResultStatus::Approved],
    'all published' => [[ResultStatus::Published, ResultStatus::Published], ResultStatus::Published],
    'one approved' => [[ResultStatus::Published, ResultStatus::Approved], ResultStatus::Approved],
    'one draft' => [[ResultStatus::Published, ResultStatus::Draft], ResultStatus::Draft],
    'one missing' => [[ResultStatus::Approved], ResultStatus::Draft],
    'nothing' => [[], ResultStatus::Draft],
]);

it('is a draft without components', function (): void {
    expect((new ScoreSummaries(new WeightedAverage))->status([], []))->toBe(ResultStatus::Draft);
});
