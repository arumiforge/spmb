<?php

declare(strict_types=1);

namespace Modules\Tes\Models;

use CodeIgniter\Model;

/**
 * Insert-only history of test results (table test_result_versions, D-123). Shared interface of overhaul stage 12.
 */
class TestResultVersionModel extends Model
{
    protected $table          = 'test_result_versions';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps  = true;
    protected $updatedField   = '';
    protected $allowedFields  = ['test_result_id', 'version', 'score', 'grade', 'status', 'note', 'reason', 'changed_by'];

    /**
     * Copies a test_results row (as it is now) into the history.
     *
     * @param array<string, mixed> $result
     */
    public function record(array $result, ?int $changedBy, ?string $reason = null): void
    {
        $this->insert([
            'test_result_id' => (int) $result['id'],
            'version'        => (int) $result['version'],
            'score'          => $result['score'] ?? null,
            'grade'          => $result['grade'] ?? null,
            'status'         => (string) $result['status'],
            'note'           => $result['note'] ?? null,
            'reason'         => $reason,
            'changed_by'     => $changedBy,
        ]);
    }

    /**
     * Versions of one result, newest first, with the staff name (`staff_name`).
     *
     * @return list<array<string, mixed>>
     */
    public function forResult(int $resultId): array
    {
        return $this->select('test_result_versions.*')
            ->select('COALESCE(NULLIF(u.full_name, \'\'), u.username) AS staff_name', false)
            ->join('users u', 'u.id = test_result_versions.changed_by', 'left')
            ->where('test_result_id', $resultId)
            ->orderBy('version', 'DESC')
            ->findAll();
    }
}
