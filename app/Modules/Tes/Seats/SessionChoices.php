<?php

declare(strict_types=1);

namespace App\Modules\Tes\Seats;

use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestHoliday;
use App\Modules\Tes\Models\TestSession;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * The sessions staff can pick for one applicant (D-061, D-064): of the registration's academic year, for its wave or
 * for every wave, active, not on a test holiday and not the present session. Full sessions stay in the list, so staff
 * see why they cannot be picked. A first seat is only offered from today on; a move goes to an earlier or past date
 * only for staff who manage the schedule. The same rules are checked again on saving (SeatService and
 * StaffSeatChanges). Holds no state (Octane).
 */
final class SessionChoices
{
    /**
     * Upcoming sessions first (soonest first), then past ones (latest first), with the room and the seats taken.
     *
     * @return Collection<int, TestSession>
     */
    public function for(Registration $registration, ?TestAssignment $current, bool $manages): Collection
    {
        $sessions = TestSession::query()
            ->active()
            ->where('academic_year_id', $registration->academic_year_id)
            ->where(static fn (Builder $query) => $query->whereNull('wave_id')->orWhere('wave_id', $registration->wave_id))
            ->whereNotIn('test_date', TestHoliday::query()->select('date'))
            ->when($current instanceof TestAssignment, static fn (Builder $query) => $query->whereKeyNot($current?->session_id))
            ->when(! $current instanceof TestAssignment || ! $manages, static fn (Builder $query) => $query->upcoming())
            ->when(
                $current instanceof TestAssignment && ! $manages,
                static fn (Builder $query) => $query->whereDate('test_date', '>=', $current?->session->test_date->toDateString() ?? ''),
            )
            ->with('room')
            ->withCount('assignments')
            ->ordered()
            ->get();

        [$past, $upcoming] = $sessions->partition(static fn (TestSession $session): bool => $session->isPast());

        return new Collection([...$upcoming->values()->all(), ...$past->reverse()->values()->all()]);
    }
}
