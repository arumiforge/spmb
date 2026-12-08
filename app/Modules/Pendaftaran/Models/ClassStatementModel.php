<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Models;

use App\Models\Concerns\Auditable;
use CodeIgniter\Model;

/**
 * Final statements per class (D-116). class_type_id NULL = every class. Changing the Indonesian text
 * raises the version, so a consent record always names the exact sentence that was ticked.
 */
class ClassStatementModel extends Model
{
    use Auditable;

    protected $table          = 'class_statements';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'class_type_id', 'code', 'text', 'text_en', 'text_ar', 'version', 'is_required', 'is_active', 'sort_order',
    ];
    protected $validationRules = [
        'code' => 'required|max_length[40]|regex_match[/\A[a-z0-9_]+\z/]',
        'text' => 'required',
    ];

    protected function initialize(): void
    {
        $this->registerAuditCallbacks();
        array_unshift($this->beforeUpdate, 'bumpVersion');
    }

    /**
     * Active statements shown for a class: those for every class first, then the class's own.
     *
     * @return list<array<string, mixed>>
     */
    public function forClass(int $classTypeId): array
    {
        return $this->where('is_active', 1)
            ->groupStart()->where('class_type_id', null)->orWhere('class_type_id', $classTypeId)->groupEnd()
            ->orderBy('class_type_id IS NULL', 'DESC', false)->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')
            ->findAll();
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    protected function bumpVersion(array $data): array
    {
        if (! isset($data['data']['text']) || array_key_exists('version', $data['data'])) {
            return $data;
        }

        $ids = (array) ($data['id'] ?? []);

        if (count($ids) !== 1) {
            return $data;
        }

        $row = $this->db->table($this->table)->select('text, version')->where('id', (int) $ids[0])->get()->getRowArray();

        if ($row !== null && trim((string) $row['text']) !== trim((string) $data['data']['text'])) {
            $data['data']['version'] = (int) $row['version'] + 1;
        }

        return $data;
    }
}
