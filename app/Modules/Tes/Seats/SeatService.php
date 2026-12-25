<?php

declare(strict_types=1);

namespace App\Modules\Tes\Seats;

use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Enums\TestStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\RegistrationHistory;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Enums\ScheduleChangeKind;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestHoliday;
use App\Modules\Tes\Models\TestResult;
use App\Modules\Tes\Models\TestScheduleChange;
use App\Modules\Tes\Models\TestSession;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * The single place that changes test seats (D-059, D-060, D-064). Each change runs in one tenant transaction that
 * locks the registration row and then the target session row (always in that order), so a session never gets more
 * seats than its quota under concurrent requests and a registration never gets two seats. Each change writes:
 *
 * - the seat (`test_assignments`, at most one per registration; the seat number is the lowest free one),
 * - a `test_schedule_changes` row (append-only),
 * - one audit event on the registration (`test_allocated`, `test_assigned`, `test_moved`, `test_removed`) with the
 *   session and seat number only,
 * - `registrations.test_status` (scheduled / unscheduled) as an audited model change with a `registration_history`
 *   row (area `test_status`), the convention of other area statuses (Berkas `document_status`). A status already
 *   past "scheduled" (present, absent, finished) is left alone when a first seat is given; a move sets it back to
 *   scheduled, because the attendance recorded for the old session is cleared.
 *
 * Attendance (R15a, D-061, D-268) is recorded here too, because it lives on the seat: record() and
 * markRemainingAbsent(). Every mark or undo writes exactly one audit event `test_attendance` per applicant, with the
 * seat before and after; the change of `test_status` it brings gets its history row but no second audit event.
 * Someone with a test value stays present or finished until the values are emptied (D-270); the score services lock the
 * registration first too, so a value and an undo never cross.
 *
 * Permission rules stay with the callers: a full session only with `tes.atur` and an explicit tick (`$allowFull`,
 * D-151), a move to an earlier date only with `tes.atur` (isEarlier(), D-064). Refusals are ValidationExceptions on
 * the key `session` with friendly text (lang `TesKursi`). Holds no state (Octane).
 */
final readonly class SeatService
{
    public const string ERROR_KEY = 'session';

    public function __construct(private AuditLogger $audit) {}

    /**
     * Gives the registration a seat in the session. `$kind` is Allocated (automatic allocation: `assigned_by` stays
     * NULL) or Assigned (staff). Refused when the registration already has a seat (use move()), is cancelled or
     * deleted, or when the session is gone, inactive, of another year or wave, on a holiday or full (unless
     * `$allowFull`).
     *
     * @throws ValidationException
     */
    public function place(
        Registration $registration,
        TestSession $session,
        ?int $by,
        ScheduleChangeKind $kind = ScheduleChangeKind::Assigned,
        bool $allowFull = false,
        ?string $reason = null,
    ): TestAssignment {
        if ($kind !== ScheduleChangeKind::Allocated && $kind !== ScheduleChangeKind::Assigned) {
            throw new InvalidArgumentException('A seat is placed as allocated or assigned; use move() or remove().');
        }

        return DB::connection('tenant')->transaction(function () use ($registration, $session, $by, $kind, $allowFull, $reason): TestAssignment {
            $locked = $this->lockRegistration($registration);

            if ($this->currentSeat($locked) instanceof TestAssignment) {
                $this->refuse('alreadyPlaced');
            }

            $target = $this->lockSession($session);
            $this->assertFits($locked, $target, $allowFull);

            $assignment = TestAssignment::query()->create([
                'registration_id' => $locked->id,
                'session_id' => $target->id,
                'seat_number' => $this->lowestFreeSeat($target),
                'status' => AssignmentStatus::Pending,
                'assigned_by' => $kind === ScheduleChangeKind::Allocated ? null : $by,
            ]);

            $this->logChange($locked, $kind, null, $target->id, $reason, $by);
            $this->audit->school($kind->auditEvent(), $locked->getMorphClass(), $locked->id, null, $this->snapshot($assignment));

            if ($locked->test_status === TestStatus::Unscheduled) {
                $this->syncTestStatus($registration, $locked, TestStatus::Scheduled, $reason, $by);
            }

            return $assignment;
        });
    }

    /**
     * Moves the registration's seat to another session (same row, new seat number, status `rescheduled`, any
     * attendance cleared). The target is checked like place(); a seat marked present or finished is refused.
     *
     * @throws ValidationException
     */
    public function move(Registration $registration, TestSession $to, ?int $by, string $reason, bool $allowFull = false): TestAssignment
    {
        return DB::connection('tenant')->transaction(function () use ($registration, $to, $by, $reason, $allowFull): TestAssignment {
            $locked = $this->lockRegistration($registration);
            $assignment = $this->movableSeat($locked);

            if ($assignment->session_id === $to->id) {
                $this->refuse('sameSession');
            }

            $target = $this->lockSession($to);
            $this->assertFits($locked, $target, $allowFull);

            $before = $this->snapshot($assignment);
            $assignment->forceFill([
                'session_id' => $target->id,
                'seat_number' => $this->lowestFreeSeat($target),
                'status' => AssignmentStatus::Rescheduled,
                'attended_at' => null,
                'recorded_by' => null,
                'assigned_by' => $by,
            ])->save();
            $assignment->unsetRelation('session');

            $this->logChange($locked, ScheduleChangeKind::Moved, $before['session_id'], $target->id, $reason, $by);
            $this->audit->school(ScheduleChangeKind::Moved->auditEvent(), $locked->getMorphClass(), $locked->id, $before, $this->snapshot($assignment));
            $this->syncTestStatus($registration, $locked, TestStatus::Scheduled, $reason, $by);

            return $assignment;
        });
    }

    /**
     * Takes the registration's seat away (the row is deleted; the change log keeps it) and sets the test status
     * back to unscheduled. A seat marked present or finished is refused.
     *
     * @throws ValidationException
     */
    public function remove(Registration $registration, ?int $by, ?string $reason): void
    {
        DB::connection('tenant')->transaction(function () use ($registration, $by, $reason): void {
            $locked = $this->lockRegistration($registration, allowGone: true);
            $assignment = $this->movableSeat($locked);
            $before = $this->snapshot($assignment);

            $assignment->delete();

            $this->logChange($locked, ScheduleChangeKind::Removed, $before['session_id'], null, $reason, $by);
            $this->audit->school(ScheduleChangeKind::Removed->auditEvent(), $locked->getMorphClass(), $locked->id, $before, null);
            $this->syncTestStatus($registration, $locked, TestStatus::Unscheduled, $reason, $by);
        });
    }

    /**
     * Records attendance on the registration's seat: Present, Absent or Finished, or Pending to undo a mark ("Belum
     * tes"). Present and Finished keep the time of arrival, Absent and the undo clear it. The same status again
     * changes and logs nothing. Refused without a seat, for a cancelled or deleted registration, and when the seat is
     * no longer in `$at` (the session the staff member is looking at).
     *
     * @return bool whether something changed
     *
     * @throws ValidationException
     */
    public function record(Registration $registration, AssignmentStatus $status, int $by, ?TestSession $at = null): bool
    {
        if ($status === AssignmentStatus::Rescheduled) {
            throw new InvalidArgumentException('Only move() reschedules a seat.');
        }

        return DB::connection('tenant')->transaction(function () use ($registration, $status, $by, $at): bool {
            $locked = $this->lockRegistration($registration);
            $assignment = $this->currentSeat($locked);

            if (! $assignment instanceof TestAssignment) {
                $this->refuse('notPlaced');
            }

            if ($at instanceof TestSession && $assignment->session_id !== $at->id) {
                $this->refuse('otherSession');
            }

            return $this->mark($registration, $locked, $assignment, $status, $by);
        });
    }

    /**
     * Marks everybody in the session without a recorded attendance as absent, one audit event each. Refused until the
     * session has ended (school time). The seats are read again under their lock, so someone recorded present at the
     * same moment keeps that mark.
     *
     * @return int how many were marked
     *
     * @throws ValidationException
     */
    public function markRemainingAbsent(TestSession $session, int $by): int
    {
        if (! $session->hasEnded()) {
            $this->refuse('notEnded');
        }

        return DB::connection('tenant')->transaction(function () use ($session, $by): int {
            $registrations = Registration::query()
                ->whereNot('status', RegistrationStatus::Cancelled)
                ->whereIn('id', TestAssignment::query()
                    ->select('registration_id')
                    ->where('session_id', $session->id)
                    ->whereIn('status', [AssignmentStatus::Pending, AssignmentStatus::Rescheduled]))
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $marked = 0;

            foreach ($registrations as $registration) {
                $assignment = $this->currentSeat($registration);

                if ($assignment instanceof TestAssignment && $assignment->session_id === $session->id && $assignment->status->isUnrecorded()) {
                    $marked += (int) $this->mark($registration, $registration, $assignment, AssignmentStatus::Absent, $by);
                }
            }

            return $marked;
        });
    }

    /** The registration's current seat with its session, or null. */
    public function seatOf(Registration $registration): ?TestAssignment
    {
        return TestAssignment::query()->with('session.room')->where('registration_id', $registration->id)->first();
    }

    /**
     * Whether moving the seat to the session would bring the test to an earlier date (the caller then requires
     * `tes.atur`, D-064). Compares dates only.
     */
    public function isEarlier(TestAssignment $current, TestSession $to): bool
    {
        return $to->test_date->toDateString() < $current->session->test_date->toDateString();
    }

    /** Writes the attendance on the locked seat; false when it already says so. */
    private function mark(Registration $caller, Registration $locked, TestAssignment $assignment, AssignmentStatus $status, int $by): bool
    {
        if ($assignment->status === $status || ($status === AssignmentStatus::Pending && $assignment->status->isUnrecorded())) {
            return false;
        }

        $before = $this->snapshot($assignment);
        $cameIn = $status === AssignmentStatus::Present || $status === AssignmentStatus::Finished;

        if (! $cameIn && TestResult::query()->where('registration_id', $locked->id)->withValue()->exists()) {
            $this->refuse('hasScores');
        }

        $assignment->forceFill([
            'status' => $status,
            'attended_at' => $cameIn ? ($assignment->attended_at ?? now()) : null,
            'recorded_by' => $status === AssignmentStatus::Pending ? null : $by,
        ])->save();

        $this->audit->school(AuditEvent::TestAttendance, $locked->getMorphClass(), $locked->id, $before, $this->snapshot($assignment));
        $this->syncTestStatus($caller, $locked, $status->testStatus(), null, $by, audited: false);

        return true;
    }

    private function lockRegistration(Registration $registration, bool $allowGone = false): Registration
    {
        $locked = Registration::query()->withTrashed()->whereKey($registration->id)->lockForUpdate()->first();

        if (! $locked instanceof Registration || (! $allowGone && $locked->trashed())) {
            $this->refuse('registrationMissing');
        }

        if (! $allowGone && $locked->status === RegistrationStatus::Cancelled) {
            $this->refuse('registrationCancelled');
        }

        return $locked;
    }

    private function lockSession(TestSession $session): TestSession
    {
        $locked = TestSession::query()->whereKey($session->id)->lockForUpdate()->first();

        if (! $locked instanceof TestSession) {
            $this->refuse('sessionMissing');
        }

        return $locked;
    }

    private function currentSeat(Registration $registration): ?TestAssignment
    {
        return TestAssignment::query()->where('registration_id', $registration->id)->lockForUpdate()->first();
    }

    private function movableSeat(Registration $registration): TestAssignment
    {
        $assignment = $this->currentSeat($registration);

        if (! $assignment instanceof TestAssignment) {
            $this->refuse('notPlaced');
        }

        if (! $assignment->isMovable()) {
            $this->refuse('notMovable', ['status' => mb_strtolower($assignment->status->label())]);
        }

        return $assignment;
    }

    private function assertFits(Registration $registration, TestSession $session, bool $allowFull): void
    {
        if (! $session->is_active) {
            $this->refuse('sessionInactive');
        }

        if ($session->academic_year_id !== $registration->academic_year_id) {
            $this->refuse('otherYear');
        }

        if (! $session->isForWave($registration->wave_id)) {
            $this->refuse('otherWave');
        }

        if (TestHoliday::covers($session->test_date)) {
            $this->refuse('holiday');
        }

        if (! $allowFull && $session->assignments()->count() >= $session->quota) {
            $this->refuse('sessionFull');
        }
    }

    /** The lowest seat number not taken in the session (1, 2, … filling gaps left by moves and removals). */
    private function lowestFreeSeat(TestSession $session): int
    {
        $taken = TestAssignment::query()
            ->where('session_id', $session->id)
            ->whereNotNull('seat_number')
            ->orderBy('seat_number')
            ->pluck('seat_number');

        $seat = 1;

        foreach ($taken as $number) {
            if ($number > $seat) {
                break;
            }

            if ($number === $seat) {
                $seat++;
            }
        }

        return $seat;
    }

    private function logChange(Registration $registration, ScheduleChangeKind $kind, ?int $from, ?int $to, ?string $reason, ?int $by): void
    {
        TestScheduleChange::query()->create([
            'registration_id' => $registration->id,
            'from_session_id' => $from,
            'to_session_id' => $to,
            'kind' => $kind,
            'reason' => $reason,
            'changed_by' => $by,
        ]);
    }

    /**
     * Keeps `registrations.test_status` in step with the seat on the locked row and with the caller's instance, plus a
     * history row when it changed. The save is audited, except for attendance, which writes its own event.
     */
    private function syncTestStatus(Registration $caller, Registration $locked, TestStatus $status, ?string $reason, ?int $by, bool $audited = true): void
    {
        $previous = $locked->test_status;

        if ($previous === $status) {
            return;
        }

        $locked->test_status = $status;
        $audited ? $locked->save() : $locked->saveQuietly();

        RegistrationHistory::query()->create([
            'registration_id' => $locked->id,
            'area' => 'test_status',
            'from_value' => $previous->value,
            'to_value' => $status->value,
            'reason' => $reason,
            'changed_by' => $by,
        ]);

        $caller->setAttribute('test_status', $status);
        $caller->syncOriginalAttribute('test_status');
    }

    /**
     * @return array{session_id: int, seat_number: int|null, status: string}
     */
    private function snapshot(TestAssignment $assignment): array
    {
        return [
            'session_id' => $assignment->session_id,
            'seat_number' => $assignment->seat_number,
            'status' => $assignment->status->value,
        ];
    }

    /**
     * @param  array<string, string>  $replace
     *
     * @throws ValidationException
     */
    private function refuse(string $key, array $replace = []): never
    {
        throw ValidationException::withMessages([self::ERROR_KEY => __('TesKursi.errors.'.$key, $replace)]);
    }
}
