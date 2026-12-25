<?php

declare(strict_types=1);

namespace App\Modules\Tes\Scores;

use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Models\AcademicYear;
use Illuminate\Database\Eloquent\Collection;

/**
 * Row locks of the score services, always in this order inside one tenant transaction: academic year, registrations by
 * id, seats, results by id. Entry and approval share the year; a change of components holds it alone, so a value never
 * arrives while its component changes and the totals of the year are computed from one set of components. SeatService
 * locks the registration first too, so attendance and values wait for each other (D-270).
 */
final class ScoreLocks
{
    public static function shareYear(int $academicYearId): void
    {
        AcademicYear::query()->whereKey($academicYearId)->sharedLock()->first();
    }

    public static function holdYear(int $academicYearId): void
    {
        AcademicYear::query()->whereKey($academicYearId)->lockForUpdate()->first();
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, Registration> by id, deleted ones included
     */
    public static function registrations(array $ids): Collection
    {
        return Registration::query()->withTrashed()->with('student')->whereKey($ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
    }
}
