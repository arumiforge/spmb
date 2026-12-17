<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Models;

use CodeIgniter\Model;

/**
 * Re-registration of one registration (table reregistrations, D-127, D-160): status (mirrored in
 * registrations.reregistration_status), exception reason, who started and confirmed it, the proof number and
 * the staff notes. Not Auditable: Services\ReregistrationService is the only writer and logs one meaningful
 * audit event per change.
 */
class ReregistrationModel extends Model
{
    public const BELUM        = 'belum';
    public const DALAM_PROSES = 'dalam_proses';
    public const SUDAH        = 'sudah';
    public const MUNDUR       = 'mengundurkan_diri';
    public const BATAL        = 'batal';

    /**
     * @var list<string>
     */
    public const STATUSES = [self::BELUM, self::DALAM_PROSES, self::SUDAH, self::MUNDUR, self::BATAL];

    /**
     * Statuses that end the re-registration; only daftar-ulang.setujui reopens them.
     *
     * @var list<string>
     */
    public const CLOSED = [self::SUDAH, self::MUNDUR, self::BATAL];

    protected $table         = 'reregistrations';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'registration_id', 'status', 'exception_reason', 'started_at', 'started_by', 'confirmed_at', 'confirmed_by',
        'proof_number', 'notes',
    ];

    /**
     * @return array<string, mixed>|null
     */
    public function forRegistration(int $registrationId): ?array
    {
        $row = $this->where('registration_id', $registrationId)->first();

        return is_array($row) ? $row : null;
    }
}
