<?php

declare(strict_types=1);

namespace App\Central\Billing\Subscriptions;

use App\Central\Models\School;
use App\Enums\SchoolStatus;
use App\Modules\Pengaturan\Support\SchoolTime;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;

/**
 * "Today" for billing: a calendar day in the school's own time zone (`school.timezone`, D-169, D-231). The zone is a
 * school setting, so it is read with the school as the current tenant; the previous current school comes back
 * afterwards. A school still provisioning has no database yet and uses Asia/Jakarta.
 */
final readonly class BillingClock
{
    public const string FALLBACK_ZONE = 'Asia/Jakarta';

    public function today(School $school): CarbonImmutable
    {
        return CarbonImmutable::instance(Date::now())->setTimezone($this->zone($school))->startOfDay();
    }

    public function zone(School $school): string
    {
        if ($school->status === SchoolStatus::Provisioning) {
            return self::FALLBACK_ZONE;
        }

        $current = School::current();

        if ($current instanceof School && $current->is($school)) {
            return resolve(SchoolTime::class)->zone();
        }

        /** @var string */
        return $school->execute(static fn (): string => resolve(SchoolTime::class)->zone());
    }
}
