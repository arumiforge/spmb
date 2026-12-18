<?php

declare(strict_types=1);

namespace App\Platform\Modules;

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
     * Scheduled jobs; the registry runs them per school only where the module is on. Default: none.
     */
    public function schedule(Schedule $schedule): void {}

    /**
     * Pennant feature name of the module.
     */
    final public function feature(): string
    {
        return 'module:'.$this->key();
    }
}
