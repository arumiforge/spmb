<?php

declare(strict_types=1);

namespace App\Modules\Statistik\Support;

use App\Modules\Pengaturan\Models\AcademicYear;
use Illuminate\Http\Request;

/**
 * The academic year Statistik reads: `?tahun=<id>` when that year exists, otherwise the current year, otherwise the
 * newest one. Null when the school has no academic year yet.
 */
final class StatistikYear
{
    public const string PARAMETER = 'tahun';

    public static function fromRequest(Request $request): ?AcademicYear
    {
        $chosen = $request->query(self::PARAMETER);

        if (is_string($chosen) && ctype_digit($chosen) && strlen($chosen) < 10) {
            $year = AcademicYear::query()->find((int) $chosen);

            if ($year instanceof AcademicYear) {
                return $year;
            }
        }

        return AcademicYear::current() ?? AcademicYear::query()->ordered()->first();
    }
}
