<?php

declare(strict_types=1);

namespace App\Platform\Plans;

use App\Support\Enums\HasValues;

/**
 * Billing period of a plan (rewrite plan §5.2). Stored as `text` + CHECK (EnumCheck).
 */
enum PlanPeriod: string
{
    use HasValues;

    case Monthly = 'monthly';
    case Yearly = 'yearly';
    case AcademicYear = 'academic_year';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'Per bulan',
            self::Yearly => 'Per tahun',
            self::AcademicYear => 'Per tahun ajaran',
        };
    }
}
