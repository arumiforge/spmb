<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Models;

use App\Models\Concerns\Auditable;
use CodeIgniter\Model;

/**
 * Monthly income bands of the interview (Pengaturan → Wawancara, D-126), with optional lower and upper amounts.
 * School settings, not applicant data, so changes are audited row by row. Rows in use are switched off, not
 * deleted; unused rows are soft deleted (Services\InterviewLists).
 */
class IncomeBandModel extends Model
{
    use Auditable;

    protected $table          = 'income_bands';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = ['label', 'label_en', 'label_ar', 'min_amount', 'max_amount', 'sort_order', 'is_active'];

    protected function initialize(): void
    {
        $this->registerAuditCallbacks();
    }

    /**
     * Rows in display order (switched-off ones included).
     *
     * @return list<array<string, mixed>>
     */
    public function ordered(): array
    {
        return $this->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->findAll();
    }
}
