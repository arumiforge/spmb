<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Services;

use CodeIgniter\Events\Events;
use InvalidArgumentException;
use Modules\Pendaftaran\Models\RegistrationModel;

/**
 * The status areas of a registration (D-127): each area has its own column and values, changed only
 * here so the history and the audit log follow. The service that owns an area (documents, tests,
 * results, re-registration, payments, equipment, interview) calls change() when its own data changes.
 *
 * Event for other modules: registration_status_changed(int $registrationId, string $area, string $from, string $to).
 */
class RegistrationStatus
{
    /**
     * Area column → allowed values, the first is the default.
     */
    public const AREAS = [
        'status'                => ['registered', 'verified', 'cancelled'],
        'document_status'       => ['incomplete', 'pending', 'to_follow', 'complete'],
        'test_status'           => ['unscheduled', 'scheduled', 'present', 'absent', 'finished'],
        'result_status'         => ['none', 'published'],
        'reregistration_status' => ['belum', 'dalam_proses', 'sudah', 'mengundurkan_diri', 'batal'],
        'payment_status'        => ['belum_bayar', 'cicilan', 'lunas', 'lebih_bayar', 'bebas_biaya'],
        'equipment_status'      => ['belum', 'sebagian', 'lengkap'],
        'administration_status' => ['belum_lengkap', 'lengkap', 'ditutup'],
        'interview_status'      => ['belum', 'dalam_proses', 'selesai', 'pengecualian_disetujui'],
    ];

    /**
     * Values that are exceptions and need a reason (D-127).
     */
    public const NEEDS_REASON = [
        'reregistration_status' => ['mengundurkan_diri', 'batal'],
        'interview_status'      => ['pengecualian_disetujui'],
        'administration_status' => ['ditutup'],
    ];

    public function __construct(
        private ?RegistrationModel $registrations = null,
        private ?RegistrationHistory $history = null,
    ) {
        $this->registrations ??= model(RegistrationModel::class, false);
        $this->history       ??= new RegistrationHistory();
    }

    /**
     * Sets one area of a registration. Returns false when it already had that value (nothing written).
     *
     * @throws InvalidArgumentException unknown area or value, missing reason, unknown registration
     */
    public function change(int $registrationId, string $area, string $value, ?string $reason = null, ?int $by = null): bool
    {
        self::assertValid($area, $value);

        if (in_array($value, self::NEEDS_REASON[$area] ?? [], true) && trim((string) $reason) === '') {
            throw new InvalidArgumentException("A reason is required for {$area} = {$value}.");
        }

        $row = $this->registrations->withDeleted()->find($registrationId)
            ?? throw new InvalidArgumentException('Registration not found: ' . $registrationId);
        $from = (string) $row[$area];

        if ($from === $value) {
            return false;
        }

        $this->registrations->update($registrationId, [$area => $value]);
        $this->history->record($registrationId, $area, $from, $value, $reason, $by);
        Events::trigger('registration_status_changed', $registrationId, $area, $from, $value);

        return true;
    }

    public static function isValid(string $area, string $value): bool
    {
        return in_array($value, self::AREAS[$area] ?? [], true);
    }

    /**
     * @throws InvalidArgumentException
     */
    public static function assertValid(string $area, string $value): void
    {
        if (! array_key_exists($area, self::AREAS)) {
            throw new InvalidArgumentException('Unknown status area: ' . $area);
        }

        if (! self::isValid($area, $value)) {
            throw new InvalidArgumentException("Unknown value for {$area}: {$value}");
        }
    }
}
