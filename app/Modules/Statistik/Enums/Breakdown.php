<?php

declare(strict_types=1);

namespace App\Modules\Statistik\Enums;

use App\Support\Enums\HasValues;

/**
 * One breakdown of the Statistik page (D-262), also the `{bagian}` of its CSV download (`/admin/statistik/unduh/…`).
 * The values are the Indonesian URL slugs.
 */
enum Breakdown: string
{
    use HasValues;

    case Wave = 'gelombang';
    case ClassType = 'kelas';
    case Status = 'status';
    case OriginSchool = 'sekolah-asal';
    case Region = 'wilayah';

    /** Key of the breakdown's texts in lang/<locale>/Statistik.php (`sections.<key>`). */
    public function textKey(): string
    {
        return match ($this) {
            self::Wave => 'wave',
            self::ClassType => 'classType',
            self::Status => 'status',
            self::OriginSchool => 'originSchool',
            self::Region => 'region',
        };
    }

    /** Whether the breakdown counts every registration (status) or only the ones that are not cancelled. */
    public function includesCancelled(): bool
    {
        return $this === self::Status;
    }

    /**
     * Whether the rows are sorted by count (long lists) or keep the school's own order (waves, classes, statuses).
     */
    public function sortsByCount(): bool
    {
        return $this === self::OriginSchool || $this === self::Region;
    }
}
