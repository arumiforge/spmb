<?php

declare(strict_types=1);

namespace App\Modules\Tes\Seats;

use App\Models\User;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Providers\TesServiceProvider;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Seat changes made by hand for one applicant (D-059, D-064, D-151): the rules SeatService leaves to its callers, then
 * SeatService itself. Without `tes.atur` a full session is always refused (the tick is ignored) and a move never goes
 * to an earlier or past date; a first seat never goes to a past session. The registration and the session are locked
 * in SeatService's order before the rules are checked, so a change made at the same moment cannot slip past them.
 * Refusals are ValidationExceptions on SeatService::ERROR_KEY. Holds no state (Octane).
 */
final readonly class StaffSeatChanges
{
    public function __construct(private SeatService $seats) {}

    /**
     * @throws ValidationException
     */
    public function assign(Registration $registration, int $sessionId, User $staff, ?string $reason, bool $allowFull): TestAssignment
    {
        return $this->locked($registration, $sessionId, function (TestSession $session) use ($registration, $staff, $reason, $allowFull): TestAssignment {
            $manages = $this->manages($staff);

            if (! $this->seats->seatOf($registration) instanceof TestAssignment) {
                if ($session->isPast()) {
                    $this->refuse('pastFirstSeat');
                }

                $this->refuseFull($session, $manages);
            }

            return $this->seats->place($registration, $session, $staff->id, allowFull: $manages && $allowFull, reason: $reason);
        });
    }

    /**
     * @throws ValidationException
     */
    public function move(Registration $registration, int $sessionId, User $staff, string $reason, bool $allowFull): TestAssignment
    {
        return $this->locked($registration, $sessionId, function (TestSession $session) use ($registration, $staff, $reason, $allowFull): TestAssignment {
            $manages = $this->manages($staff);
            $current = $this->seats->seatOf($registration);

            // No seat, a recorded attendance and the same session are SeatService's own refusals.
            if (! $manages && $current instanceof TestAssignment && $current->isMovable() && $current->session_id !== $session->id) {
                if ($session->isPast()) {
                    $this->refuse('past');
                }

                if ($this->seats->isEarlier($current, $session)) {
                    $this->refuse('earlier');
                }

                $this->refuseFull($session, $manages);
            }

            return $this->seats->move($registration, $session, $staff->id, $reason, $manages && $allowFull);
        });
    }

    /**
     * Someone turned up at this session without a seat here: moves the seat (or gives a first one) by the rules above,
     * reason "Hadir di sesi lain", then records them present, all or nothing (D-151, D-268).
     *
     * @throws ValidationException
     */
    public function arrive(Registration $registration, int $sessionId, User $staff, bool $allowFull): void
    {
        $this->locked($registration, $sessionId, function (TestSession $session) use ($registration, $staff, $allowFull): TestAssignment {
            $reason = Copy::get('TesKursi.reasons.arrived');
            $current = $this->seats->seatOf($registration);

            $seat = match (true) {
                ! $current instanceof TestAssignment => $this->assign($registration, $session->id, $staff, $reason, $allowFull),
                $current->session_id === $session->id => $current,
                default => $this->move($registration, $session->id, $staff, $reason, $allowFull),
            };

            $this->seats->record($registration, AssignmentStatus::Present, $staff->id, $session);

            return $seat;
        });
    }

    /**
     * @throws ValidationException
     */
    public function remove(Registration $registration, User $staff, string $reason): void
    {
        $this->seats->remove($registration, $staff->id, $reason);
    }

    /**
     * @param  Closure(TestSession): TestAssignment  $change
     */
    private function locked(Registration $registration, int $sessionId, Closure $change): TestAssignment
    {
        return DB::connection('tenant')->transaction(static function () use ($registration, $sessionId, $change): TestAssignment {
            Registration::query()->withTrashed()->whereKey($registration->id)->lockForUpdate()->first();
            $session = TestSession::query()->whereKey($sessionId)->lockForUpdate()->first();

            if (! $session instanceof TestSession) {
                throw ValidationException::withMessages([SeatService::ERROR_KEY => Copy::get('TesKursi.errors.sessionMissing')]);
            }

            return $change($session);
        });
    }

    /** SeatService refuses a full session too, but its text points to the tick, which only `tes.atur` staff see. */
    private function refuseFull(TestSession $session, bool $manages): void
    {
        if (! $manages && $session->is_active && $session->isFull()) {
            $this->refuse('full');
        }
    }

    private function manages(User $staff): bool
    {
        return $staff->can(TesServiceProvider::MANAGE);
    }

    /**
     * @throws ValidationException
     */
    private function refuse(string $key): never
    {
        throw ValidationException::withMessages([SeatService::ERROR_KEY => Copy::get('TesJadwalPendaftar.errors.'.$key)]);
    }
}
