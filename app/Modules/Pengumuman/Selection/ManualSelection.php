<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Selection;

use App\Modules\Pengaturan\Models\AcademicYear;

/** `manual`: staff choose every result themselves and see the test scores beside it. */
final class ManualSelection implements SelectionStrategy
{
    public function suggestions(AcademicYear $year, array $registrationIds): array
    {
        return [];
    }
}
