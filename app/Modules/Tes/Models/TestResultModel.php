<?php

declare(strict_types=1);

namespace Modules\Tes\Models;

use CodeIgniter\Model;

/**
 * Test results (table test_results, D-123). One row per registration and component; status draft → approved →
 * published; `version` grows on every change and each version is copied to test_result_versions.
 *
 * Not Auditable: Services\ScoreEntry and Services\ScoreApproval write one meaningful audit event per change and
 * are the only writers. Shared interface of overhaul stage 12.
 */
class TestResultModel extends Model
{
    public const DRAFT     = 'draft';
    public const APPROVED  = 'approved';
    public const PUBLISHED = 'published';

    /**
     * @var list<string>
     */
    public const STATUSES = [self::DRAFT, self::APPROVED, self::PUBLISHED];

    protected $table          = 'test_results';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'registration_id', 'component_id', 'session_id', 'score', 'grade', 'note', 'status', 'version',
        'entered_by', 'approved_by', 'approved_at', 'published_at',
    ];

    /**
     * Results of one registration keyed by component id.
     *
     * @return array<int, array<string, mixed>>
     */
    public function forRegistration(int $registrationId): array
    {
        $out = [];

        foreach ($this->where('registration_id', $registrationId)->findAll() as $row) {
            $out[(int) $row['component_id']] = $row;
        }

        return $out;
    }

    /**
     * Results for several registrations: [registration_id][component_id] => row.
     *
     * @param list<int> $registrationIds
     *
     * @return array<int, array<int, array<string, mixed>>>
     */
    public function forRegistrations(array $registrationIds): array
    {
        if ($registrationIds === []) {
            return [];
        }

        $out = [];

        foreach ($this->whereIn('registration_id', $registrationIds)->findAll() as $row) {
            $out[(int) $row['registration_id']][(int) $row['component_id']] = $row;
        }

        return $out;
    }

    /**
     * Score progress of every session of a year, for the Isi Nilai list. Counts only seated registrations that
     * are not cancelled or deleted, and only the components given (the year's active ones):
     * - complete: participants with a value (score or grade) for every one of those components;
     * - draft / approved / published: results per status.
     *
     * @param list<int> $componentIds
     *
     * @return array<int, array{complete: int, draft: int, approved: int, published: int}> session id => counts
     */
    public function progressBySession(int $academicYearId, array $componentIds): array
    {
        if ($componentIds === []) {
            return [];
        }

        $rows = $this->db->table('test_assignments a')
            ->select('a.session_id, a.registration_id')
            ->select('COALESCE(SUM(tr.score IS NOT NULL OR tr.grade IS NOT NULL), 0) AS filled', false)
            ->select("COALESCE(SUM(tr.status = 'draft'), 0) AS draft, COALESCE(SUM(tr.status = 'approved'), 0) AS approved, COALESCE(SUM(tr.status = 'published'), 0) AS published", false)
            ->join('test_sessions s', 's.id = a.session_id')
            ->join('registrations r', 'r.id = a.registration_id')
            ->join($this->db->prefixTable('test_results') . ' tr', 'tr.registration_id = a.registration_id AND tr.component_id IN (' . implode(',', array_map('intval', $componentIds)) . ')', 'left', false)
            ->where('s.academic_year_id', $academicYearId)
            ->where('s.deleted_at', null)
            ->where('r.deleted_at', null)
            ->where('r.status <>', 'cancelled')
            ->groupBy('a.session_id, a.registration_id')
            ->get()
            ->getResultArray();

        $out   = [];
        $count = count($componentIds);

        foreach ($rows as $row) {
            $id = (int) $row['session_id'];
            $out[$id] ??= ['complete' => 0, 'draft' => 0, 'approved' => 0, 'published' => 0];

            if ((int) $row['filled'] >= $count) {
                $out[$id]['complete']++;
            }

            foreach ([self::DRAFT, self::APPROVED, self::PUBLISHED] as $status) {
                $out[$id][$status] += (int) $row[$status];
            }
        }

        return $out;
    }

    /**
     * Results of the registrations given, locked until the end of the caller's transaction:
     * [registration_id][component_id] => row.
     *
     * @param list<int> $registrationIds
     *
     * @return array<int, array<int, array<string, mixed>>>
     */
    public function lockForRegistrations(array $registrationIds): array
    {
        if ($registrationIds === []) {
            return [];
        }

        $sql = $this->db->table($this->table)->whereIn('registration_id', array_map('intval', $registrationIds))
            ->orderBy('id', 'ASC')->getCompiledSelect();
        $out = [];

        foreach ($this->db->query($sql . ' FOR UPDATE')->getResultArray() as $row) {
            $out[(int) $row['registration_id']][(int) $row['component_id']] = $row;
        }

        return $out;
    }
}
