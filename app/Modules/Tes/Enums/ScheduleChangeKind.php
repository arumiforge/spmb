<?php

declare(strict_types=1);

namespace App\Modules\Tes\Enums;

use App\Platform\Audit\AuditEvent;
use App\Support\Enums\HasValues;

/**
 * Kind of a test seat change (`test_schedule_changes.kind`, D-059): placed by the automatic allocation, placed by
 * staff, moved to another session, taken away. Each kind has its audit event on the registration.
 */
enum ScheduleChangeKind: string
{
    use HasValues;

    case Allocated = 'allocated';
    case Assigned = 'assigned';
    case Moved = 'moved';
    case Removed = 'removed';

    public function label(): string
    {
        return match ($this) {
            self::Allocated => 'Dijadwalkan otomatis',
            self::Assigned => 'Dijadwalkan petugas',
            self::Moved => 'Dipindah',
            self::Removed => 'Dihapus dari jadwal',
        };
    }

    public function auditEvent(): AuditEvent
    {
        return match ($this) {
            self::Allocated => AuditEvent::TestAllocated,
            self::Assigned => AuditEvent::TestAssigned,
            self::Moved => AuditEvent::TestMoved,
            self::Removed => AuditEvent::TestRemoved,
        };
    }
}
