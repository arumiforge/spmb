<?php

declare(strict_types=1);

namespace App\Platform\Plans;

use App\Support\Enums\HasValues;
use Carbon\CarbonImmutable;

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

    /**
     * The new last day after paying one more period from `$endsOn` (the current last day), D-230. An academic-year
     * plan runs twelve months like a yearly one; it lines up with the school year through its first end date.
     */
    public function advance(CarbonImmutable $endsOn): CarbonImmutable
    {
        return match ($this) {
            self::Monthly => $endsOn->addMonthsNoOverflow(1),
            self::Yearly, self::AcademicYear => $endsOn->addYearsNoOverflow(1),
        };
    }
}
