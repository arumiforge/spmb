<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Models;

use CodeIgniter\Model;

/**
 * Statements an applicant ticked (D-116): a snapshot of the code, text and version shown, the answer,
 * time, IP address and browser. Append-only; never updated or deleted.
 */
class ConsentRecordModel extends Model
{
    protected $table         = 'consent_records';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $updatedField  = '';
    protected $allowedFields = [
        'registration_id', 'statement_id', 'statement_code', 'text', 'version', 'answer', 'answered_at', 'ip_address', 'user_agent',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function forRegistration(int $registrationId): array
    {
        return $this->where('registration_id', $registrationId)->orderBy('id', 'ASC')->findAll();
    }
}
