<?php

declare(strict_types=1);

namespace App\Modules\Analitik\Support;

use App\Modules\Analitik\Enums\BreakdownDimension;

/**
 * One counted page view, held in memory between the end of the request and the terminate step of
 * App\Modules\Analitik\Http\Middleware\CountVisit (D-236). The IP address and browser string are only used there to
 * build the daily visitor hash; they are never written anywhere.
 */
final readonly class Visit
{
    /**
     * @param  string  $date  day of the visit in the school's time zone (`Y-m-d`)
     * @param  array<value-of<BreakdownDimension>, string>  $breakdowns  value per dimension; a missing dimension is not counted
     */
    public function __construct(
        public string $schoolId,
        public string $date,
        public string $ip,
        public string $userAgent,
        public array $breakdowns,
    ) {}
}
