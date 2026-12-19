<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Changes;

use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cancels a registration with a reason (staff, `pendaftar.edit`, D-251): status `cancelled`, a history row from the
 * old status and an audit row. It no longer counts toward the wave quota; RestoreRegistration brings it back.
 */
final readonly class CancelRegistration
{
    public function __construct(private RegistrationHistoryWriter $history) {}

    public function handle(Registration $registration, string $reason, ?int $by): void
    {
        if ($registration->status === RegistrationStatus::Cancelled) {
            throw ValidationException::withMessages(['form' => __('PendaftaranStafDetail.errors.alreadyCancelled')]);
        }

        DB::connection('tenant')->transaction(function () use ($registration, $reason, $by): void {
            $from = $registration->status;
            $registration->status = RegistrationStatus::Cancelled;
            $registration->save();
            $this->history->write($registration, 'status', $from->value, RegistrationStatus::Cancelled->value, $reason, $by);
        });
    }
}
