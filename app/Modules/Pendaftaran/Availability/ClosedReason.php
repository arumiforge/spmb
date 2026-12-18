<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Availability;

/**
 * Why the public registration form is closed, in the order the checks run (D-243). The closed page names the first
 * failing one (friendly text in `PendaftaranAturan.closed.*`).
 */
enum ClosedReason: string
{
    /** `registration.online_open` is off. */
    case OnlineClosed = 'online_closed';

    /** The RegistrationGate (subscription) refuses. */
    case Gate = 'gate';

    /** No academic year is current. */
    case NoAcademicYear = 'no_academic_year';

    /** No active wave of the current year is open now. */
    case NoOpenWave = 'no_open_wave';

    /** The open wave reached its quota (D-047). */
    case WaveFull = 'wave_full';

    /** `plan.applicants_per_year` is reached. */
    case PlanLimit = 'plan_limit';

    /** The number pattern has no free counter value left ("nomor habis", D-146, D-242). */
    case NumbersExhausted = 'numbers_exhausted';

    /** The friendly text in the current language. */
    public function message(): string
    {
        return (string) __('PendaftaranAturan.closed.'.$this->value);
    }
}
