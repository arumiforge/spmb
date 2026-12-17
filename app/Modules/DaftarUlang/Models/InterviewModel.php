<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Models;

use CodeIgniter\Model;

/**
 * Parent/guardian interview of one registration (D-126, D-161). Readable only with wawancara.view or
 * wawancara.edit. Deliberately not Auditable: Services\InterviewService writes its own audit entries, which never
 * carry answers (income above all). Every write goes through that service.
 */
class InterviewModel extends Model
{
    public const STATUSES = ['belum', 'dalam_proses', 'selesai', 'pengecualian_disetujui'];

    protected $table         = 'interviews';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['registration_id', 'status', 'interviewer_id', 'started_at', 'finished_at', 'notes', 'exception_reason'];

    /**
     * @return array<string, mixed>|null
     */
    public function forRegistration(int $registrationId): ?array
    {
        $row = $this->where('registration_id', $registrationId)->first();

        return is_array($row) ? $row : null;
    }
}
