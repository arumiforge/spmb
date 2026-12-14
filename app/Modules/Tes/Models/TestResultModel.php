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
}
