<?php

declare(strict_types=1);

namespace App\Modules\Tes\Enums;

use App\Modules\Pendaftaran\Enums\TestStatus;
use App\Support\Enums\HasValues;

/**
 * Status of an applicant's test seat (`test_assignments.status`, D-059, D-061). A seat still waiting (pending,
 * rescheduled) or missed (absent) may be moved or taken away; one marked present or finished may not (the mark is
 * undone first, D-064). Attendance goes through SeatService::record().
 */
enum AssignmentStatus: string
{
    use HasValues;

    case Pending = 'pending';
    case Present = 'present';
    case Absent = 'absent';
    case Rescheduled = 'rescheduled';
    case Finished = 'finished';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Belum tes',
            self::Present => 'Hadir',
            self::Absent => 'Tidak hadir',
            self::Rescheduled => 'Dijadwalkan ulang',
            self::Finished => 'Selesai',
        };
    }

    /** Whether nobody has recorded attendance on the seat yet. */
    public function isUnrecorded(): bool
    {
        return $this === self::Pending || $this === self::Rescheduled;
    }

    /** The registration's `test_status` that goes with this seat status. */
    public function testStatus(): TestStatus
    {
        return match ($this) {
            self::Pending, self::Rescheduled => TestStatus::Scheduled,
            self::Present => TestStatus::Present,
            self::Absent => TestStatus::Absent,
            self::Finished => TestStatus::Finished,
        };
    }

    /** Whether the seat may still be moved to another session or taken away (not present or finished). */
    public function isMovable(): bool
    {
        return $this !== self::Present && $this !== self::Finished;
    }
}
