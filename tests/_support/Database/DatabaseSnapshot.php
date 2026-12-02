<?php

namespace Tests\Support\Database;

use CodeIgniter\Database\BaseConnection;

/**
 * Process-wide state for FastDatabase (D-113): the test database is migrated once per
 * PHPUnit process, its data is remembered, and before each later test only the tables a
 * test touched are emptied (TRUNCATE, so ids start at 1 again) and refilled.
 *
 * The database is rebuilt (every table dropped, then migrated) whenever the migrations
 * table or the schema changed since the snapshot, for example after a class that still uses
 * the plain DatabaseTestTrait or a test that dropped a table on purpose. Dropping instead of
 * rolling back keeps a half-changed schema from breaking the rebuild.
 */
final class DatabaseSnapshot
{
    private static ?string $marker = null;

    /**
     * @var list<string> table names without prefix
     */
    private static array $tables = [];

    /**
     * @var array<string, list<array<string, mixed>>> rows per table right after migrating
     */
    private static array $rows = [];

    /**
     * @var array<string, int> AUTO_INCREMENT per table right after migrating
     */
    private static array $autoIncrement = [];

    /**
     * @param callable(): void $migrate migrates the empty database to the latest version
     */
    public static function prepare(BaseConnection $db, callable $migrate): void
    {
        if (self::$marker !== null && self::$marker === self::marker($db)) {
            self::restore($db);

            return;
        }

        self::wipe($db);
        $migrate();
        self::take($db);
    }

    /**
     * Drops every table and view of the connected (test) database.
     */
    public static function wipe(BaseConnection $db): void
    {
        $db->query('SET FOREIGN_KEY_CHECKS = 0');

        try {
            foreach ($db->query('SHOW FULL TABLES')->getResultArray() as $row) {
                [$name, $type] = array_values($row);
                $db->query(($type === 'VIEW' ? 'DROP VIEW `' : 'DROP TABLE `') . str_replace('`', '', (string) $name) . '`');
            }
        } finally {
            $db->query('SET FOREIGN_KEY_CHECKS = 1');
            $db->resetDataCache();
        }
    }

    /**
     * Forgets the snapshot, so the next test migrates from scratch.
     */
    public static function forget(): void
    {
        self::$marker = null;
    }

    private static function marker(BaseConnection $db): string
    {
        $migrations = $db->prefixTable('migrations');
        $last       = $db->tableExists('migrations', false)
            ? (string) ($db->query("SELECT MAX(id) AS id FROM `{$migrations}`")->getRow()->id ?? '0')
            : 'none';

        // A few tests change the schema on purpose (drop a table to provoke an error);
        // the column and index list catches that.
        $schema = $db->query(
            "SELECT CONCAT_WS(':', TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_KEY) AS c
             FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
             UNION ALL
             SELECT CONCAT_WS(':', TABLE_NAME, INDEX_NAME, COLUMN_NAME, NON_UNIQUE) AS c
             FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE()
             ORDER BY c",
        )->getResultArray();

        return $db->getDatabase() . '|' . $last . '|' . md5(implode("\n", array_column($schema, 'c')));
    }

    private static function take(BaseConnection $db): void
    {
        $prefix = $db->getPrefix();
        $tables = [];

        foreach ($db->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->getResultArray() as $row) {
            $name = (string) array_values($row)[0];
            if ($prefix !== '' && ! str_starts_with($name, $prefix)) {
                continue;
            }
            $name = substr($name, strlen($prefix));
            if ($name !== 'migrations') {
                $tables[] = $name;
            }
        }

        self::$tables        = $tables;
        self::$rows          = [];
        self::$autoIncrement = self::autoIncrement($db);

        foreach (self::nonEmpty($db) as $table) {
            self::$rows[$table] = $db->query('SELECT * FROM `' . $db->prefixTable($table) . '`')->getResultArray();
        }

        self::$marker = self::marker($db);
    }

    private static function restore(BaseConnection $db): void
    {
        $dirty = array_fill_keys(self::nonEmpty($db), true) + array_fill_keys(array_keys(self::$rows), true);

        foreach (self::autoIncrement($db) as $table => $value) {
            if ($value !== (self::$autoIncrement[$table] ?? $value)) {
                $dirty[$table] = true;
            }
        }

        if ($dirty === []) {
            return;
        }

        $db->query('SET FOREIGN_KEY_CHECKS = 0');

        try {
            foreach (array_keys($dirty) as $table) {
                $db->query('TRUNCATE TABLE `' . $db->prefixTable($table) . '`');
                if (! empty(self::$rows[$table])) {
                    $db->table($table)->insertBatch(self::$rows[$table]);
                }
            }
        } finally {
            $db->query('SET FOREIGN_KEY_CHECKS = 1');
        }
    }

    /**
     * Tables (without prefix) that hold at least one row, in one round trip.
     *
     * @return list<string>
     */
    private static function nonEmpty(BaseConnection $db): array
    {
        if (self::$tables === []) {
            return [];
        }

        $parts = [];

        foreach (self::$tables as $table) {
            $parts[] = '(SELECT ' . $db->escape($table) . ' AS t FROM `' . $db->prefixTable($table) . '` LIMIT 1)';
        }

        return array_column($db->query(implode(' UNION ALL ', $parts))->getResultArray(), 't');
    }

    /**
     * @return array<string, int>
     */
    private static function autoIncrement(BaseConnection $db): array
    {
        $db->query('SET SESSION information_schema_stats_expiry = 0');

        $prefix = $db->getPrefix();
        $values = [];
        $rows   = $db->query(
            'SELECT TABLE_NAME AS t, AUTO_INCREMENT AS ai FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND AUTO_INCREMENT IS NOT NULL',
        )->getResultArray();

        foreach ($rows as $row) {
            $name  = (string) $row['t'];
            $table = substr($name, strlen($prefix));
            if (($prefix === '' || str_starts_with($name, $prefix)) && in_array($table, self::$tables, true)) {
                $values[$table] = (int) $row['ai'];
            }
        }

        return $values;
    }
}
