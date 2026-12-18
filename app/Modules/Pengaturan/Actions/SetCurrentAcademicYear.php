<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Actions;

use App\Modules\Pengaturan\Models\AcademicYear;
use Illuminate\Support\Facades\DB;

/** Makes one academic year the current year and clears the previous one, in one transaction (both audited). */
final class SetCurrentAcademicYear
{
    public function handle(AcademicYear $year): AcademicYear
    {
        return DB::connection('tenant')->transaction(static function () use ($year): AcademicYear {
            AcademicYear::query()->where('is_current', true)->whereKeyNot($year->id)->get()
                ->each(static function (AcademicYear $other): void {
                    $other->is_current = false;
                    $other->save();
                });

            $year->is_current = true;
            $year->save();

            return $year;
        });
    }
}
