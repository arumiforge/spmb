<?php

declare(strict_types=1);

namespace App\Modules\Tes\Sessions;

use App\Modules\Tes\Models\TestHoliday;
use App\Modules\Tes\Models\TestSession;
use Carbon\CarbonInterface;

/**
 * The rules every new or changed test session follows (D-059, D-061): no two sessions in one room overlap on a date,
 * inactive sessions included (D-061), and holidays get no sessions. Used by the session forms and the session
 * generator. Holds no state (Octane).
 */
final readonly class SessionRules
{
    /**
     * Whether a session in the room on the date from `$start` to `$end` (`H:i`) would overlap another session there
     * (active or not; deleted ones do not count). `$ignoreId` leaves out the session being changed.
     */
    public function conflicts(CarbonInterface|string $date, string $start, string $end, int $roomId, ?int $ignoreId = null): bool
    {
        return TestSession::query()
            ->where('room_id', $roomId)
            ->whereDate('test_date', $date instanceof CarbonInterface ? $date->toDateString() : $date)
            ->where('starts_at', '<', $this->clock($end))
            ->where('ends_at', '>', $this->clock($start))
            ->when($ignoreId !== null, static fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    /** Whether the date is a test holiday. */
    public function isHoliday(CarbonInterface|string $date): bool
    {
        return TestHoliday::covers($date);
    }

    private function clock(string $time): string
    {
        return substr($time, 0, 5).':00';
    }
}
