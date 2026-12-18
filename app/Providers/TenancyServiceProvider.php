<?php

declare(strict_types=1);

namespace App\Providers;

use App\Central\Models\School;
use App\Platform\Settings\Contracts\SchoolSettings;
use App\Tenancy\Exceptions\NoCurrentSchool;
use App\Tenancy\SchoolDatabaseManager;
use App\Tenancy\Tasks\SetLocaleAndTimezoneTask;
use Illuminate\Database\Connection;
use Illuminate\Database\Connectors\ConnectionFactory;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Laravel\Octane\Events\RequestTerminated;
use Laravel\Octane\Events\TaskTerminated;
use Laravel\Octane\Events\TickTerminated;
use Laravel\Octane\Events\WorkerErrorOccurred;
use Spatie\Multitenancy\Events\MadeTenantCurrentEvent;

/**
 * Wiring of the database-per-school tenancy (D-165, rewrite plan §2–3).
 */
final class TenancyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SchoolDatabaseManager::class);
    }

    public function boot(): void
    {
        // `migrate` without --path runs the central migrations; reference and tenant folders are migrated
        // explicitly (spmb:install, SchoolDatabaseManager).
        $this->loadMigrationsFrom(database_path('migrations/central'));

        $this->guardTenantConnection();
        $this->forgetSchoolAfterOctaneOperations();
        $this->applySchoolSettingsWhenCurrent();
    }

    /**
     * Switch tasks run before spatie binds the school as current, so settings that need the settings store (which
     * reads the current school) are applied once it is current.
     */
    private function applySchoolSettingsWhenCurrent(): void
    {
        Event::listen(MadeTenantCurrentEvent::class, static function (): void {
            SetLocaleAndTimezoneTask::applySchoolSettings(resolve(SchoolSettings::class));
        });
    }

    /**
     * Without a current school the `tenant` connection has no database name; PostgreSQL would then fall back to
     * a database named after the login role. Refuse to connect instead.
     */
    private function guardTenantConnection(): void
    {
        /** @var DatabaseManager $db */
        $db = $this->app->make('db');

        $db->extend('tenant', function (array $config, string $name): Connection {
            if (! is_string($config['database'] ?? null) || $config['database'] === '') {
                throw NoCurrentSchool::forConnection($name);
            }

            /** @var ConnectionFactory $factory */
            $factory = $this->app->make('db.factory');

            return $factory->make($config, $name);
        });
    }

    /**
     * spatie registers the same listeners only when $_SERVER['LARAVEL_OCTANE'] is set at boot; registering them
     * always is harmless (the events never fire outside Octane) and keeps them testable.
     */
    private function forgetSchoolAfterOctaneOperations(): void
    {
        Event::listen(
            [RequestTerminated::class, TaskTerminated::class, TickTerminated::class, WorkerErrorOccurred::class],
            static function (): void {
                School::forgetCurrent();
            },
        );
    }
}
