<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Actions;

use App\Modules\Referensi\Models\OriginSchoolLocal;

/**
 * Shows a deactivated school of the school's own list on the registration form again.
 */
final class ActivateOriginSchool
{
    public function handle(OriginSchoolLocal $school): OriginSchoolLocal
    {
        if (! $school->is_active) {
            $school->is_active = true;
            $school->save();
        }

        return $school;
    }
}
