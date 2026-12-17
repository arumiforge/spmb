<?php

declare(strict_types=1);

namespace App\Tenancy\Tasks;

use Spatie\Multitenancy\Contracts\IsTenant;
use Spatie\Multitenancy\Tasks\SwitchTenantTask;

/**
 * Applies the school's locale and time zone (D-169: stored UTC, shown in the school's zone).
 *
 * TODO(R2): read both from the school settings once the settings repository exists; until then this task does
 * nothing and the app defaults apply.
 */
final class SetLocaleAndTimezoneTask implements SwitchTenantTask
{
    public function makeCurrent(IsTenant $tenant): void
    {
        // TODO(R2): app()->setLocale(<school locale>) and set the display time zone from the school settings.
    }

    public function forgetCurrent(): void
    {
        // TODO(R2): restore the platform defaults.
    }
}
