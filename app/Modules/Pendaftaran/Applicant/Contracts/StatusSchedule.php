<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Applicant\Contracts;

use App\Modules\Pendaftaran\Models\Registration;

/**
 * The applicant's test seat for the status page and the registration card (D-062). Bound by the Tes module, which
 * checks its own module switch and reads the current seat each time; when nothing is bound, or forApplicant() returns
 * null, both show "not scheduled yet".
 *
 * Shape of the answer (texts already in the request's language):
 * - `scheduled`: the applicant has a seat in a session;
 * - `visible`: the school shows schedules to applicants (setting `tes.schedule_visible`); when false the status page
 *   and the card show nothing of the seat;
 * - `date`: the session's day as `Y-m-d`; `dateLabel`: that day for people ("Senin, 6 Juli 2027");
 * - `time`: start and end as "08.00–10.00";
 * - `room`: the room's name; `location`: where the room is (building, floor), when the school filled it in;
 * - `status`: the seat's state key (for example `scheduled`, `rescheduled`); `statusLabel`: that state for people;
 * - `instructions`: the school's test instructions (`tes.instructions`) in the request's language.
 * The seat's fields (`date` to `statusLabel`) are null while the applicant has no seat. null instead of an array: no
 * schedule data at all (module off).
 */
interface StatusSchedule
{
    /**
     * @return array{scheduled: bool, visible: bool, date: string|null, dateLabel: string|null, time: string|null, room: string|null, location: string|null, status: string|null, statusLabel: string|null, instructions: string|null}|null
     */
    public function forApplicant(Registration $registration): ?array;
}
