<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Platform\Plans\Models\Plan;
use App\Platform\Plans\PlanPeriod;

/**
 * Small builders for billing tests (R9). Test files must not declare global helper functions of their own: Pest
 * loads many files into one process, so a second declaration would fail.
 */
final class BillingFixtures
{
    public static function plan(string $code = 'dasar', PlanPeriod $period = PlanPeriod::Yearly, string $price = '1200000'): Plan
    {
        return Plan::query()->create(['code' => $code, 'name' => 'Paket '.ucfirst($code), 'price' => $price, 'period' => $period, 'active' => true]);
    }
}
