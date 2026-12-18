<?php

declare(strict_types=1);

namespace App\Platform\Modules;

use App\Central\Models\School;
use App\Platform\Modules\Http\Middleware\EnsureModuleIsOn;
use App\Platform\Plans\Models\Plan;
use App\Platform\Plans\Models\PlanLimit;
use App\Platform\Plans\PlanLimits;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

/**
 * Wiring of the platform modules component (R2, D-185): the module registry, the per-school module manager, plan
 * limits, the `module:<key>` route middleware and the scheduler hook.
 */
final class ModulesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ModuleRegistry::class);
        $this->app->scoped(PlanLimits::class);
        $this->app->scoped(ModuleManager::class);
    }

    public function boot(Router $router): void
    {
        $router->aliasMiddleware(ModuleRegistry::MIDDLEWARE, EnsureModuleIsOn::class);

        $this->app->make(ModuleRegistry::class)->boot($router, loadRoutes: ! $this->app->routesAreCached());

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $this->app->make(ModuleScheduler::class)->register($schedule);
        });

        // app(), not $this->app: under Octane the scoped instance lives in the request's sandbox container.
        $flush = static function (): void {
            if (app()->resolved(PlanLimits::class)) {
                resolve(PlanLimits::class)->flush();
            }
        };

        School::saved($flush);
        Plan::saved($flush);
        Plan::deleted($flush);
        PlanLimit::saved($flush);
        PlanLimit::deleted($flush);
    }
}
