<?php

declare(strict_types=1);

namespace App\Modules\Analitik\Enums;

/**
 * How page views of a day are split in `analytics_daily_breakdowns` (D-236): the page path (without language prefix
 * or query), the referring host (`langsung` without one), the device type (phone, tablet, desktop) or the page language.
 */
enum BreakdownDimension: string
{
    case Page = 'page';
    case Referrer = 'referrer';
    case Device = 'device';
    case Language = 'language';
}
