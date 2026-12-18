<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Actions;

use App\Modules\Referensi\Models\OriginSchoolLocal;

/**
 * Hides a school of the school's own list from the registration form. The row stays (no hard delete):
 * registrations that already name it keep it.
 */
final class DeactivateOriginSchool
{
    public function handle(OriginSchoolLocal $school): OriginSchoolLocal
    {
        if ($school->is_active) {
            $school->is_active = false;
            $school->save();
        }

        return $school;
    }
}
