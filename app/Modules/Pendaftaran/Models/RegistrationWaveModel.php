<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Models;

use App\Models\Concerns\Auditable;
use CodeIgniter\Model;

/**
 * Registration waves with opening and closing times (D-121), replacing `waves`. Times are WIB
 * (Asia/Jakarta, the app time zone). Waves of one year never overlap (inactive and deleted ones excepted
 * for deleted only): see overlapping(). The wave of a registration is picked by WaveResolver.
 */
class RegistrationWaveModel extends Model
{
    use Auditable;

    public const QUOTA_MODES = ['none', 'close', 'online_limit'];

    protected $table          = 'registration_waves';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'academic_year_id', 'number', 'name', 'name_en', 'name_ar', 'opens_at', 'closes_at', 'quota', 'quota_mode', 'online_quota',
        'announcement_at', 'reregistration_starts_at', 'reregistration_ends_at', 'test_schedule_pending',
        'description', 'description_en', 'description_ar', 'is_active',
    ];

    protected function initialize(): void
    {
        $this->registerAuditCallbacks();
    }

    /**
     * Waves of one academic year (active and inactive), in opening order.
     *
     * @return list<array<string, mixed>>
     */
    public function forYear(int $academicYearId): array
    {
        return $this->where('academic_year_id', $academicYearId)
            ->orderBy('opens_at', 'ASC')->orderBy('number', 'ASC')->findAll();
    }

    /**
     * The first wave of the year whose time range overlaps [$opensAt, $closesAt], or null. Inactive waves
     * count too: switching a wave on later must not create an overlap (D-121).
     *
     * @return array<string, mixed>|null
     */
    public function overlapping(int $academicYearId, string $opensAt, string $closesAt, ?int $exceptId = null): ?array
    {
        $builder = $this->where('academic_year_id', $academicYearId)
            ->where('opens_at <=', $closesAt)
            ->where('closes_at >=', $opensAt);

        if ($exceptId !== null) {
            $builder->where('id !=', $exceptId);
        }

        return $builder->orderBy('opens_at', 'ASC')->first();
    }

    /**
     * True when another wave of the year already uses $number (the {G} token).
     */
    public function numberTaken(int $academicYearId, int $number, ?int $exceptId = null): bool
    {
        $builder = $this->withDeleted()->where('academic_year_id', $academicYearId)->where('number', $number);

        if ($exceptId !== null) {
            $builder->where('id !=', $exceptId);
        }

        return $builder->countAllResults() > 0;
    }

    /**
     * Registrations of a wave that count for its quota (not deleted, not cancelled); $channel limits
     * them to the public form or the backup form.
     */
    public function registrationCount(int $waveId, ?string $channel = null): int
    {
        $builder = $this->db->table('registrations')
            ->where('wave_id', $waveId)
            ->where('deleted_at', null)
            ->where('status !=', 'cancelled');

        if ($channel !== null) {
            $builder->where('channel', $channel);
        }

        return $builder->countAllResults();
    }

    /**
     * True when the public form must close for this wave (D-047): quota_mode "close" and the quota is
     * reached, or "online_limit" and the public-form registrations reached online_quota. "none" never
     * closes. Staff can always use the backup form.
     *
     * @param array<string, mixed> $wave
     */
    public function isFull(array $wave): bool
    {
        $mode = (string) ($wave['quota_mode'] ?? 'none');

        if ($mode === 'close' && ($wave['quota'] ?? null) !== null && $wave['quota'] !== '') {
            return $this->registrationCount((int) $wave['id']) >= (int) $wave['quota'];
        }

        if ($mode === 'online_limit' && ($wave['online_quota'] ?? null) !== null && $wave['online_quota'] !== '') {
            return $this->registrationCount((int) $wave['id'], 'public') >= (int) $wave['online_quota'];
        }

        return false;
    }
}
