<?php

declare(strict_types=1);

namespace App\Modules\Tes\Sessions;

use App\Modules\Tes\Models\TestHoliday;
use App\Modules\Tes\Models\TestSession;
use Carbon\CarbonInterface;

/**
 * The placement rules every test session must meet, shared by the single session form and the session generator
 * (D-059, D-061, D-151):
 *
 * - no session on a test holiday,
 * - no two sessions in the same room on the same date whose times overlap. Inactive sessions count too (D-061), so a
 *   switched-off session can be switched on again without a clash; deleted sessions do not count. Times touch without
 *   overlapping when one ends exactly when the other starts.
 *
 * Times are school-local clock times `H:i` (or `H:i:s`). Holds no state (Octane).
 */
final readonly class SessionRules
{
    /** Whether the date (`Y-m-d` or a date value) is a test holiday. */
    public function isHoliday(CarbonInterface|string $date): bool
    {
        return TestHoliday::covers($date);
    }

    /**
     * Whether another session (active or not) in the room overlaps the date and time span. `$ignoreId` leaves out the
     * session being edited.
     */
    public function conflicts(
        CarbonInterface|string $date,
        string $startsAt,
        string $endsAt,
        int $roomId,
        ?int $ignoreId = null,
    ): bool {
        return $this->conflicting($date, $startsAt, $endsAt, $roomId, $ignoreId) instanceof TestSession;
    }

    /**
     * The first session (by start time) that overlaps, for a message naming it; null when nothing overlaps.
     */
    public function conflicting(
        CarbonInterface|string $date,
        string $startsAt,
        string $endsAt,
        int $roomId,
        ?int $ignoreId = null,
    ): ?TestSession {
        $day = $date instanceof CarbonInterface ? $date->toDateString() : $date;

        return TestSession::query()
            ->where('room_id', $roomId)
            ->whereDate('test_date', $day)
            ->where('starts_at', '<', $this->clock($endsAt))
            ->where('ends_at', '>', $this->clock($startsAt))
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->oldest('starts_at')
            ->orderBy('id')
            ->first();
    }

    /** `H:i` or `H:i:s` as `H:i:s` for comparison with the `time` columns. */
    private function clock(string $time): string
    {
        return strlen($time) === 5 ? $time.':00' : $time;
    }
}
