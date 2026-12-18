<?php

declare(strict_types=1);

namespace App\Central\Settings;

use Illuminate\Support\ServiceProvider;

/**
 * "Pengaturan platform": the Platform Admin page for the `platform.*` settings of the catalogue (rewrite plan §5.1).
 */
final class PlatformSettingsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (! $this->app->routesAreCached()) {
            $this->loadRoutesFrom(__DIR__.'/routes.php');
        }
    }
}
