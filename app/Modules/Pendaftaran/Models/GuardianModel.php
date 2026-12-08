<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Models;

use App\Models\Concerns\Auditable;
use CodeIgniter\Model;

/**
 * Father, mother and guardian of a student (one row per relation). No economic data here (D-126).
 */
class GuardianModel extends Model
{
    use Auditable;

    public const RELATIONS = ['father', 'mother', 'guardian'];

    protected $table         = 'guardians';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['student_id', 'relation', 'name', 'guardian_relation', 'is_alive', 'nik', 'phone', 'email', 'address'];

    protected function initialize(): void
    {
        $this->registerAuditCallbacks();
    }

    /**
     * Guardians of a student keyed by relation (father, mother, guardian).
     *
     * @return array<string, array<string, mixed>>
     */
    public function forStudent(int $studentId): array
    {
        $rows = $this->where('student_id', $studentId)->findAll();

        return array_column($rows, null, 'relation');
    }
}
