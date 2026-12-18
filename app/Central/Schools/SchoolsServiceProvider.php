<?php

declare(strict_types=1);

namespace App\Central\Schools;

use App\Central\Models\School;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * "Sekolah" (D-203, D-219): the schools list, the provisioning wizard and engine, and status changes on the
 * central hosts.
 */
final class SchoolsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Registered once the gate is first used (as AdminsServiceProvider does).
        $this->callAfterResolving(Gate::class, static function (Gate $gate): void {
            $gate->policy(School::class, SchoolPolicy::class);
        });

        if (! $this->app->routesAreCached()) {
            $this->loadRoutesFrom(__DIR__.'/routes.php');
        }
    }
}
