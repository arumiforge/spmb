<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Models;

use CodeIgniter\Model;

/**
 * Append-only history of class, wave and area-status changes per registration (D-115, D-121, D-127).
 * Written by RegistrationHistory; never updated or deleted.
 */
class RegistrationHistoryModel extends Model
{
    protected $table          = 'registration_history';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $updatedField   = '';
    protected $allowedFields  = ['registration_id', 'area', 'from_value', 'to_value', 'reason', 'changed_by'];

    /**
     * History of one registration, newest first.
     *
     * @return list<array<string, mixed>>
     */
    public function forRegistration(int $registrationId): array
    {
        return $this->where('registration_id', $registrationId)->orderBy('created_at', 'DESC')->orderBy('id', 'DESC')->findAll();
    }
}
