<?php

declare(strict_types=1);

namespace App\Modules\Kartu\Contracts;

use App\Models\User;
use App\Modules\Pendaftaran\Models\Registration;

/**
 * Test attendance on the card check page (`/kartu/{token}`), for signed-in staff (D-151, D-268). Bound by the Tes
 * module, which checks its own module switch and the staff member's permission; when nothing is bound, or forStaff()
 * returns null, the page shows nothing about tests. Reading only: it never records anything.
 *
 * Shape of the answer (day in the request's language, times in the school's time zone):
 * - `status`: `none` (no seat yet), `pending`, `rescheduled`, `present`, `absent` or `finished`;
 * - `session`: day, time, room and the optional name of the session, or null without a seat;
 * - `arrivedAt`: when the applicant was first recorded as present, or null;
 * - `recordUrl`: where the "Catat Hadir" button posts to, or null when there is nothing to record;
 * - `sessionUrl`: the attendance page of the session, or null;
 * - `scheduleUrl`: the page that gives this applicant a seat, only without a seat.
 */
interface CardAttendance
{
    /**
     * @return array{status: string, session: array{date: string, time: string, room: string, label: string|null}|null, arrivedAt: string|null, recordUrl: string|null, sessionUrl: string|null, scheduleUrl: string|null}|null
     */
    public function forStaff(Registration $registration, string $token, User $user): ?array;
}
