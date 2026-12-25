<?php

declare(strict_types=1);

namespace App\Modules\Tes\Scores;

use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Tes\Enums\ResultStatus;
use App\Modules\Tes\Models\TestComponent;
use App\Modules\Tes\Models\TestResult;
use App\Modules\Tes\Models\TestSummary;
use Illuminate\Database\Eloquent\Collection;

/**
 * Keeps `test_summaries` in step with the results (D-155). Runs inside the transaction of the service that changed
 * something, under its locks (ScoreLocks). The status is that of the least advanced active component; a component
 * without a result counts as a draft. The committee's note is left alone. Totals are derived, so they are not audited.
 */
final readonly class ScoreSummaries
{
    private const int CHUNK = 200;

    public function __construct(private ScoreFormula $formula) {}

    /**
     * @param  list<int>  $registrationIds  registrations of one academic year
     */
    public function refresh(int $academicYearId, array $registrationIds): void
    {
        $components = TestComponent::query()->ofYear($academicYearId)->where('is_active', true)->get();

        foreach (array_chunk($registrationIds, self::CHUNK) as $ids) {
            $results = TestResult::query()->whereIn('registration_id', $ids)->get()->groupBy('registration_id');
            $summaries = TestSummary::query()->whereIn('registration_id', $ids)->get()->keyBy('registration_id');

            foreach ($ids as $id) {
                $this->write($summaries->get($id) ?? new TestSummary(['registration_id' => $id]), $components, $this->byComponent($results->get($id)));
            }
        }
    }

    /** After a change of components: every applicant of the year who has results. */
    public function refreshYear(int $academicYearId): void
    {
        $ids = [];

        foreach (Registration::query()->withTrashed()->where('academic_year_id', $academicYearId)
            ->whereIn('id', TestResult::query()->select('registration_id'))->orderBy('id')->toBase()->pluck('id') as $id) {
            $ids[] = is_numeric($id) ? (int) $id : 0;
        }

        $this->refresh($academicYearId, $ids);
    }

    /**
     * The least advanced status of the active components.
     *
     * @param  iterable<TestComponent>  $components
     * @param  array<int, TestResult>  $results
     */
    public function status(iterable $components, array $results): ResultStatus
    {
        $status = null;

        foreach ($components as $component) {
            $own = ($results[$component->id] ?? null)->status ?? ResultStatus::Draft;
            $status = $status instanceof ResultStatus ? $status->least($own) : $own;
        }

        return $status ?? ResultStatus::Draft;
    }

    /**
     * @param  Collection<int, TestComponent>  $components
     * @param  array<int, TestResult>  $results
     */
    private function write(TestSummary $summary, Collection $components, array $results): void
    {
        $totals = $this->formula->totals($components, $results);
        $status = $this->status($components, $results);

        $summary->fill([
            'total' => $totals->total,
            'weighted_total' => $totals->weightedTotal,
            'status' => $status,
            'published_at' => $status === ResultStatus::Published ? ($summary->published_at ?? now()) : null,
        ])->save();
    }

    /**
     * @param  iterable<TestResult>|null  $results
     * @return array<int, TestResult>
     */
    private function byComponent(?iterable $results): array
    {
        $byComponent = [];

        foreach ($results ?? [] as $result) {
            $byComponent[$result->component_id] = $result;
        }

        return $byComponent;
    }
}
