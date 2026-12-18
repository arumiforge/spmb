<?php

declare(strict_types=1);

use App\Support\Database\AppendOnly;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Reference: the application role may only read the reference database (rewrite plan §2.2, D-211). Where that role
 * exists on the cluster (`database.app_role`), it gets SELECT and loses every write on the reference tables, now and
 * for tables the owner creates later. Imports connect as the owner (`reference_owner` connection). Where the app
 * connects as the owner (local development, tests), the reference models refuse writes as well.
 */
return new class extends Migration
{
    private const array TABLES = ['regions', 'schools_reference', 'reference_versions'];

    public function up(): void
    {
        $role = $this->role();

        if ($role === null) {
            return;
        }

        foreach (self::TABLES as $table) {
            DB::statement(sprintf('REVOKE INSERT, UPDATE, DELETE, TRUNCATE ON TABLE %s FROM "%s"', $table, $role));
            DB::statement(sprintf('GRANT SELECT ON TABLE %s TO "%s"', $table, $role));
        }

        DB::statement(sprintf('ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT SELECT ON TABLES TO "%s"', $role));
        DB::statement(sprintf('ALTER DEFAULT PRIVILEGES IN SCHEMA public REVOKE INSERT, UPDATE, DELETE, TRUNCATE ON TABLES FROM "%s"', $role));
    }

    /**
     * The application role, unless it is missing or is the role running this migration (the owner keeps its rights).
     */
    private function role(): ?string
    {
        $role = AppendOnly::role();

        if ($role === null || ! DB::table('pg_roles')->where('rolname', $role)->exists()) {
            return null;
        }

        $current = DB::selectOne('SELECT current_user AS name');

        return is_object($current) && ($current->name ?? null) === $role ? null : $role;
    }
};
