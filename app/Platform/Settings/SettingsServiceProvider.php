<?php

declare(strict_types=1);

namespace App\Platform\Settings;

use App\Platform\Settings\Contracts\PlatformSettings;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;
use Spatie\Multitenancy\Events\ForgotCurrentTenantEvent;
use Spatie\Multitenancy\Events\MadeTenantCurrentEvent;

/**
 * Wiring of the settings store (D-183). The catalogue and the caster hold no request state and are singletons; the
 * two stores keep values in memory and are `scoped`, so Octane and queue workers start each request and job afresh.
 * A school switch inside one request (console commands, jobs, the isolation suite) drops the school store's memory.
 */
final class SettingsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SettingsCatalogue::class);
        $this->app->singleton(SettingCaster::class);
        $this->app->singleton(EnvironmentOverrides::class);

        $this->app->scoped(SchoolSettings::class, DatabaseSchoolSettings::class);
        $this->app->scoped(PlatformSettings::class, DatabasePlatformSettings::class);
    }

    public function boot(Dispatcher $events): void
    {
        $events->listen(
            [MadeTenantCurrentEvent::class, ForgotCurrentTenantEvent::class],
            function (): void {
                if (! $this->app->resolved(SchoolSettings::class)) {
                    return;
                }

                $settings = $this->app->make(SchoolSettings::class);

                if ($settings instanceof DatabaseSettings) {
                    $settings->flush();
                }
            },
        );
    }
}
