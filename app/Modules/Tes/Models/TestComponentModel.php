<?php

declare(strict_types=1);

namespace Modules\Tes\Models;

use App\Models\Concerns\Auditable;
use CodeIgniter\Model;

/**
 * Test components per academic year (table test_components, D-123). Shared interface of overhaul stage 12; the
 * settings package (a1) may add methods, other code uses only the documented ones.
 */
class TestComponentModel extends Model
{
    use Auditable;

    public const SCORE = 'score';
    public const GRADE = 'grade';

    /**
     * @var list<string>
     */
    public const KINDS = [self::SCORE, self::GRADE];

    protected $table          = 'test_components';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'academic_year_id', 'code', 'name', 'kind', 'min_score', 'max_score', 'weight', 'grade_options',
        'sort_order', 'is_active',
    ];

    protected function initialize(): void
    {
        $this->registerAuditCallbacks();
    }

    /**
     * Components of a year in display order; `grade_options` decoded to a list of strings.
     *
     * @return list<array<string, mixed>>
     */
    public function forYear(int $academicYearId, bool $activeOnly = false): array
    {
        $this->where('academic_year_id', $academicYearId);

        if ($activeOnly) {
            $this->where('is_active', 1);
        }

        $rows = $this->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->findAll();

        return array_map(static fn (array $row): array => self::decode($row), $rows);
    }

    /**
     * One row with `grade_options` decoded.
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function decode(array $row): array
    {
        $options = $row['grade_options'] ?? null;

        if (is_string($options) && $options !== '') {
            $decoded = json_decode($options, true);
            $options = is_array($decoded) ? array_values(array_map('strval', $decoded)) : [];
        }

        $row['grade_options'] = is_array($options) ? $options : [];

        return $row;
    }

    /**
     * Whether any result uses the component (then it can be switched off, not deleted).
     */
    public function isUsed(int $componentId): bool
    {
        return $this->db->table('test_results')->where('component_id', $componentId)->countAllResults() > 0;
    }
}
