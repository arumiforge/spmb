<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Changes;

use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\RegistrationHistory;
use App\Modules\Pendaftaran\Quota\ClassQuota;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Brings a cancelled registration back with a reason (staff, `pendaftar.edit`, D-251): the status it had before the
 * last cancellation (from the history, `registered` when unknown), with a history row and an audit row. A full wave
 * or class is not refused: the rows are locked and the outcome warns that it is now over its quota (WaveQuota,
 * ClassQuota, D-255).
 */
final readonly class RestoreRegistration
{
    public function __construct(
        private RegistrationHistoryWriter $history,
        private WaveQuota $quota,
        private ClassQuota $classQuota,
    ) {}

    /**
     * @return ChangeOutcome area `status` and the quota warnings
     */
    public function handle(Registration $registration, string $reason, ?int $by): ChangeOutcome
    {
        if ($registration->status !== RegistrationStatus::Cancelled) {
            throw ValidationException::withMessages(['form' => __('PendaftaranStafDetail.errors.notCancelled')]);
        }

        return DB::connection('tenant')->transaction(function () use ($registration, $reason, $by): ChangeOutcome {
            $warnings = [];
            $wave = RegistrationWave::withTrashed()->find($registration->wave_id);

            if ($wave instanceof RegistrationWave && $this->quota->lockAndCheck($wave, $registration)) {
                $warnings[] = __('PendaftaranStafDetail.warnings.waveOverQuota');
            }

            $class = ClassType::withTrashed()->find($registration->class_type_id);

            if ($class instanceof ClassType && $this->classQuota->lockAndCheck($class, $registration->academic_year_id)) {
                $warnings[] = __('PendaftaranStafDetail.warnings.classOverQuota');
            }

            $last = RegistrationHistory::query()
                ->where('registration_id', $registration->id)
                ->where('area', 'status')
                ->where('to_value', RegistrationStatus::Cancelled->value)
                ->orderByDesc('id')
                ->value('from_value');
            $status = RegistrationStatus::tryFrom(is_string($last) ? $last : '');
            $status = $status === null || $status === RegistrationStatus::Cancelled ? RegistrationStatus::Registered : $status;

            $registration->status = $status;
            $registration->save();
            $this->history->write($registration, 'status', RegistrationStatus::Cancelled->value, $status->value, $reason, $by);

            return new ChangeOutcome(['status'], $warnings);
        });
    }
}
