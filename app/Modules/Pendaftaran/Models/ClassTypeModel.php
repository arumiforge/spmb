<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Models;

use App\Models\Concerns\Auditable;
use CodeIgniter\Model;

/**
 * Classes the applicant chooses before the form (D-115); the one-digit code is the {K} token (D-117).
 */
class ClassTypeModel extends Model
{
    use Auditable;

    protected $table          = 'class_types';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'code', 'name', 'name_en', 'name_ar', 'description', 'description_en', 'description_ar', 'is_active', 'sort_order',
    ];
    protected $validationRules = [
        'code' => 'required|integer|greater_than_equal_to[0]|less_than_equal_to[9]',
        'name' => 'required|max_length[60]',
    ];

    protected function initialize(): void
    {
        $this->registerAuditCallbacks();
    }

    /**
     * Active classes in display order.
     *
     * @return list<array<string, mixed>>
     */
    public function active(): array
    {
        return $this->where('is_active', 1)->orderBy('sort_order', 'ASC')->orderBy('code', 'ASC')->findAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function byCode(int $code): ?array
    {
        return $this->where('code', $code)->first();
    }
}
