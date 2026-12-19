<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Changes;

use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Quota\ClassQuota;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Moves a registration to another class or wave (staff, `pendaftar.edit`, D-251). The registration number and the
 * `initial_*` columns keep their first values (D-117, D-242); the target wave must be an active wave of the same
 * academic year (D-243). A full wave or class is not refused: the wave or class row is locked and the outcome warns
 * that it is now over its quota (WaveQuota, ClassQuota, D-255). A cancelled registration is restored first. Each
 * change gets a history row (old and new name) with the reason, and is audited.
 */
final readonly class ChangeClassOrWave
{
    public function __construct(
        private RegistrationHistoryWriter $history,
        private WaveQuota $quota,
        private ClassQuota $classQuota,
    ) {}

    /**
     * @return ChangeOutcome the areas that changed (`class`, `wave`) and the quota warnings
     *
     * @throws ValidationException
     */
    public function handle(Registration $registration, int $classTypeId, int $waveId, string $reason, ?int $by): ChangeOutcome
    {
        if ($registration->status === RegistrationStatus::Cancelled) {
            throw ValidationException::withMessages(['form' => __('PendaftaranStafDetail.errors.cancelled')]);
        }

        $class = ClassType::query()->active()->find($classTypeId);
        $wave = RegistrationWave::query()->active()->where('academic_year_id', $registration->academic_year_id)->find($waveId);

        if (! $class instanceof ClassType) {
            throw ValidationException::withMessages(['class_type_id' => __('PendaftaranStafDetail.errors.class')]);
        }

        if (! $wave instanceof RegistrationWave) {
            throw ValidationException::withMessages(['wave_id' => __('PendaftaranStafDetail.errors.wave')]);
        }

        if ($class->id === $registration->class_type_id && $wave->id === $registration->wave_id) {
            return new ChangeOutcome;
        }

        return DB::connection('tenant')->transaction(function () use ($registration, $class, $wave, $reason, $by): ChangeOutcome {
            $areas = [];
            $warnings = [];

            if ($wave->id !== $registration->wave_id) {
                if ($this->quota->lockAndCheck($wave, $registration)) {
                    $warnings[] = __('PendaftaranStafDetail.warnings.waveOverQuota');
                }

                $from = RegistrationWave::withTrashed()->find($registration->wave_id);
                $registration->wave_id = $wave->id;
                $this->history->write($registration, 'wave', $from?->name, $wave->name, $reason, $by);
                $areas[] = 'wave';
            }

            if ($class->id !== $registration->class_type_id) {
                if ($this->classQuota->lockAndCheck($class, $registration->academic_year_id)) {
                    $warnings[] = __('PendaftaranStafDetail.warnings.classOverQuota');
                }

                $from = ClassType::withTrashed()->find($registration->class_type_id);
                $registration->class_type_id = $class->id;
                $this->history->write($registration, 'class', $from?->name, $class->name, $reason, $by);
                $areas[] = 'class';
            }

            $registration->save();

            return new ChangeOutcome($areas, $warnings);
        });
    }
}
