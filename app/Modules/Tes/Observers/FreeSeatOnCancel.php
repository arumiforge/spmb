<?php

declare(strict_types=1);

namespace App\Modules\Tes\Observers;

use App\Models\User;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Providers\TesServiceProvider;
use App\Modules\Tes\Seats\SeatService;
use App\Platform\Modules\ModuleManager;
use Illuminate\Support\Facades\Auth;

/**
 * Frees an applicant's test seat when the registration is cancelled or soft deleted (D-059, D-060), without the
 * Pendaftaran module knowing about seats. Runs inside the caller's transaction, so the seat goes with the change.
 * Only when the Tes module is on for the current school and the seat can still be taken away: a seat marked present or
 * finished stays as the record of the test. Restoring the registration does not give the seat back. A force delete
 * needs nothing (the database cascades). Resolved per event and holds no state (Octane).
 */
final class FreeSeatOnCancel
{
    public function updated(Registration $registration): void
    {
        if ($registration->wasChanged('status') && $registration->status === RegistrationStatus::Cancelled) {
            $this->free($registration, __('TesKursi.reasons.cancelled'));
        }
    }

    public function deleted(Registration $registration): void
    {
        if (! $registration->isForceDeleting()) {
            $this->free($registration, __('TesKursi.reasons.deleted'));
        }
    }

    private function free(Registration $registration, string $reason): void
    {
        if (! resolve(ModuleManager::class)->isEnabled(TesServiceProvider::KEY)) {
            return;
        }

        $seat = TestAssignment::query()->where('registration_id', $registration->id)->first();

        if (! $seat instanceof TestAssignment || ! $seat->isMovable()) {
            return;
        }

        $user = Auth::user();

        resolve(SeatService::class)->remove($registration, $user instanceof User ? $user->id : null, $reason);
    }
}
