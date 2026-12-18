<?php

declare(strict_types=1);

namespace App\Support\Database;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Append-only tables (audit logs, ledgers; rewrite plan §6.1, D-187): `REVOKE UPDATE, DELETE` from the application
 * role when that role exists on the cluster (`database.app_role`, default `spmb_app`). Where the application connects
 * as the table owner (local development, tests) PostgreSQL ignores the revoke for the owner, so models must refuse
 * update/delete as well.
 */
final class AppendOnly
{
    public static function revoke(string $table, ?string $connection = null): void
    {
        if (preg_match('/^[a-z_][a-z0-9_]{0,62}$/', $table) !== 1) {
            throw new InvalidArgumentException("Invalid table name [{$table}].");
        }

        $role = self::role();
        $db = DB::connection($connection);

        if ($role === null || ! $db->table('pg_roles')->where('rolname', $role)->exists()) {
            return;
        }

        $db->statement(sprintf('REVOKE UPDATE, DELETE, TRUNCATE ON TABLE %s FROM "%s"', $table, $role));
    }

    public static function role(): ?string
    {
        $role = config('database.app_role');

        return is_string($role) && preg_match('/^[a-z_][a-z0-9_]{0,62}$/', $role) === 1 ? $role : null;
    }
}
