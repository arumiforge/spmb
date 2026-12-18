<?php

declare(strict_types=1);

namespace App\Platform\Modules;

use App\Central\Models\School;
use App\Platform\Modules\Contracts\Module;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;

/**
 * Base class of a feature module (D-185). A module's provider registers itself as a Module; the module registry
 * (App\Platform\Modules) loads its routes behind the module's Pennant feature (404 when off), runs its scheduled
 * jobs only for schools where it is on and hides its menu and guide sections otherwise (D-147).
 */
abstract class ModuleServiceProvider extends ServiceProvider implements Module
{
    public const string TAG = 'spmb.modules';

    public function register(): void
    {
        $this->app->instance(static::class, $this);
        $this->app->tag([static::class], self::TAG);
    }

    public function isCore(): bool
    {
        return false;
    }

    public function permissions(): array
    {
        return [];
    }

    public function menu(): array
    {
        return [];
    }

    public function guideSections(): array
    {
        return [];
    }

    /**
     * Routes of the module; loaded inside the module's gate by the registry. Default: none.
     */
    public function routes(): void {}

    /**
     * Scheduled jobs, defined once on the central schedule. Per-school work goes through forEachSchool(), which
     * runs only for schools where the module is on (ModuleScheduler). Default: none.
     */
    public function schedule(Schedule $schedule): void {}

    /**
     * Runs `$callback` for every active school where this module is on, with the school current.
     *
     * @param  callable(School): mixed  $callback
     */
    protected function forEachSchool(callable $callback): void
    {
        resolve(ModuleScheduler::class)->eachSchool($this->key(), $callback);
    }

    /**
     * Pennant feature name of the module.
     */
    final public function feature(): string
    {
        return ModuleRegistry::feature($this->key());
    }
}
