<?php

declare(strict_types=1);

namespace App\Central\Admins;

use App\Central\Models\PlatformUser;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * "Admin platform" (D-206, D-207): Platform Admins manage each other's accounts on the central hosts.
 */
final class AdminsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Registered once the gate is first used (as PenggunaServiceProvider does): resolving it during boot would
        // build the permission registrar and its cache store before a worker's cache prefix is set.
        $this->callAfterResolving(Gate::class, static function (Gate $gate): void {
            $gate->policy(PlatformUser::class, AdminPolicy::class);
        });

        if (! $this->app->routesAreCached()) {
            $this->loadRoutesFrom(__DIR__.'/routes.php');
        }
    }
}
