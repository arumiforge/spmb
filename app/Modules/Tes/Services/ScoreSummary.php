<?php

declare(strict_types=1);

namespace Modules\Tes\Services;

use CodeIgniter\Database\BaseConnection;
use Modules\Tes\Models\TestComponentModel;
use Modules\Tes\Models\TestResultModel;
use Modules\Tes\Models\TestSummaryModel;

/**
 * Keeps test_summaries in step with test_results (D-123, D-154). Called by ScoreEntry and ScoreApproval after
 * every change, inside their transaction. Owned by the coordinator (overhaul stage 12).
 *
 * - total: sum of the scores of the year's active score components that have a value;
 * - weighted_total: Σ(score × weight) ÷ Σ(weight) over active weighted score components with a value, so it stays
 *   on the components' own scale; NULL when none has a value;
 * - status: `published` when every active component has a published result, `approved` when every active
 *   component has an approved or published result, otherwise `draft`. `published_at` is set when the summary
 *   becomes published and cleared when it leaves that status.
 *
 * Grades never count in the totals. The summary never decides admission by itself (D-123).
 */
class ScoreSummary
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Recomputes and saves the summary of one registration; returns the saved row.
     *
     * @return array<string, mixed>
     */
    public function recompute(int $registrationId): array
    {
        $yearId = (int) ($this->db->table('registrations')->select('academic_year_id')
            ->where('id', $registrationId)->get()->getRowArray()['academic_year_id'] ?? 0);

        $components = (new TestComponentModel($this->db))->forYear($yearId, true);
        $results    = (new TestResultModel($this->db))->forRegistration($registrationId);
        $computed   = self::compute($components, $results);

        $model    = new TestSummaryModel($this->db);
        $existing = $model->forRegistration($registrationId);

        $publishedAt = null;

        if ($computed['status'] === TestResultModel::PUBLISHED) {
            $publishedAt = ($existing !== null && $existing['status'] === TestResultModel::PUBLISHED && $existing['published_at'] !== null)
                ? $existing['published_at']
                : date('Y-m-d H:i:s');
        }

        $row = [
            'registration_id' => $registrationId,
            'total'           => $computed['total'],
            'weighted_total'  => $computed['weighted_total'],
            'status'          => $computed['status'],
            'published_at'    => $publishedAt,
        ];

        if ($existing === null) {
            $model->insert($row);
        } else {
            $model->update((int) $existing['id'], $row);
        }

        return (array) $model->forRegistration($registrationId);
    }

    /**
     * Recomputes several registrations.
     *
     * @param list<int> $registrationIds
     */
    public function recomputeMany(array $registrationIds): void
    {
        foreach (array_unique($registrationIds) as $id) {
            $this->recompute((int) $id);
        }
    }

    /**
     * Pure calculation (unit-tested): components as TestComponentModel::forYear() returns them (active only),
     * results keyed by component id.
     *
     * @param list<array<string, mixed>>       $components
     * @param array<int, array<string, mixed>> $results
     *
     * @return array{total: string|null, weighted_total: string|null, status: string}
     */
    public static function compute(array $components, array $results): array
    {
        $total        = null;
        $weightedSum  = 0.0;
        $weightSum    = 0.0;
        $allApproved  = $components !== [];
        $allPublished = $components !== [];

        foreach ($components as $component) {
            $result = $results[(int) $component['id']] ?? null;
            $status = $result['status'] ?? null;

            if ($status !== TestResultModel::PUBLISHED) {
                $allPublished = false;
            }

            if ($status !== TestResultModel::APPROVED && $status !== TestResultModel::PUBLISHED) {
                $allApproved = false;
            }

            if ($component['kind'] !== TestComponentModel::SCORE || $result === null || $result['score'] === null) {
                continue;
            }

            $score = (float) $result['score'];
            $total = ($total ?? 0.0) + $score;

            $weight = $component['weight'] ?? null;

            if ($weight !== null && (float) $weight > 0) {
                $weightedSum += $score * (float) $weight;
                $weightSum += (float) $weight;
            }
        }

        $status = $allPublished ? TestResultModel::PUBLISHED : ($allApproved ? TestResultModel::APPROVED : TestResultModel::DRAFT);

        return [
            'total'          => $total === null ? null : number_format($total, 2, '.', ''),
            'weighted_total' => $weightSum > 0 ? number_format($weightedSum / $weightSum, 2, '.', '') : null,
            'status'         => $status,
        ];
    }
}
