<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Checklist\Items;

use App\Modules\Pengaturan\Models\AcademicYear;

/** A current academic year is set. */
final class AcademicYearItem extends PengaturanItem
{
    public function key(): string
    {
        return 'academic_year';
    }

    public function permission(): string
    {
        return 'pengaturan.pendaftaran';
    }

    public function route(): string
    {
        return 'pengaturan.tahun-ajaran';
    }

    public function done(): bool
    {
        return AcademicYear::query()->where('is_current', true)->exists();
    }
}
