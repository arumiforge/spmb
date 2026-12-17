<?php

declare(strict_types=1);

namespace App\Tenancy\Tasks;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Spatie\Multitenancy\Contracts\IsTenant;
use Spatie\Multitenancy\Tasks\SwitchTenantTask;

/**
 * Points the `tenant` connection at the current school's database and drops the old connection. Without a
 * current school the database name is null and `TenancyServiceProvider` refuses to open the connection.
 */
final class SwitchSchoolDatabaseTask implements SwitchTenantTask
{
    public const string CONNECTION = 'tenant';

    public function makeCurrent(IsTenant $tenant): void
    {
        $this->useDatabase($tenant->getDatabaseName());
    }

    public function forgetCurrent(): void
    {
        $this->useDatabase(null);
    }

    private function useDatabase(?string $database): void
    {
        config(['database.connections.'.self::CONNECTION.'.database' => $database]);

        DB::purge(self::CONNECTION);

        // Octane keeps an older `db` instance in the model resolver.
        Model::setConnectionResolver(resolve('db'));
    }

    /**
     * Name of the database the `tenant` connection points at, or null without a current school.
     */
    public static function currentDatabase(): ?string
    {
        $database = config('database.connections.'.self::CONNECTION.'.database');

        return is_string($database) && $database !== '' ? $database : null;
    }
}
