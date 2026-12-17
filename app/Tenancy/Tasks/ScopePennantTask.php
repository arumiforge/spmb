<?php

declare(strict_types=1);

namespace App\Tenancy\Tasks;

use Spatie\Multitenancy\Contracts\IsTenant;
use Spatie\Multitenancy\Tasks\SwitchTenantTask;

/**
 * Scopes Laravel Pennant (modules per school, D-169) to the current school.
 *
 * TODO(R3): Pennant arrives with the modules stage; until then this task does nothing.
 */
final class ScopePennantTask implements SwitchTenantTask
{
    public function makeCurrent(IsTenant $tenant): void
    {
        // TODO(R3): set Pennant's default scope to the school and flush its in-memory cache.
    }

    public function forgetCurrent(): void
    {
        // TODO(R3): reset Pennant's default scope and flush its in-memory cache.
    }
}
