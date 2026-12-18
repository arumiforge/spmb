<?php

declare(strict_types=1);

namespace App\Tenancy\Tasks;

use Spatie\Multitenancy\Contracts\IsTenant;
use Spatie\Multitenancy\Tasks\SwitchTenantTask;
use Spatie\Permission\PermissionRegistrar;

/**
 * Keeps laravel-permission per school (D-208). The registrar is a singleton that keeps the loaded permissions and
 * roles in memory; its cache key is already per school (PrefixCacheTask prefixes the store with the school id), but
 * the in-memory copy would survive a school switch in a long-running worker or a test. Runs after PrefixCacheTask:
 * re-reads the cache store and drops what was loaded for the previous school.
 */
final class ResetPermissionsTask implements SwitchTenantTask
{
    public function makeCurrent(IsTenant $tenant): void
    {
        $this->reset();
    }

    public function forgetCurrent(): void
    {
        $this->reset();
    }

    private function reset(): void
    {
        if (app()->resolved(PermissionRegistrar::class)) {
            resolve(PermissionRegistrar::class)->initializeCache();
        }
    }
}
