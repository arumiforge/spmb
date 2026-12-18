<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Enums;

use App\Support\Enums\HasValues;

/**
 * Test area status of a registration (`registrations.test_status`).
 */
enum TestStatus: string
{
    use HasValues;

    case Unscheduled = 'unscheduled';
    case Scheduled = 'scheduled';
    case Present = 'present';
    case Absent = 'absent';
    case Finished = 'finished';

    public function label(): string
    {
        return match ($this) {
            self::Unscheduled => 'Belum dijadwalkan',
            self::Scheduled => 'Sudah dijadwalkan',
            self::Present => 'Hadir',
            self::Absent => 'Tidak hadir',
            self::Finished => 'Selesai',
        };
    }
}
