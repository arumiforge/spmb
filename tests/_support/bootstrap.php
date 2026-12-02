<?php

use Config\Cache;
use Config\Database;

/**
 * PHPUnit bootstrap: CodeIgniter's own test bootstrap, then clear this run's cache files and
 * make sure the test database exists and is empty. Parallel workers (scripts/test-parallel.php,
 * D-113) each use their own database (`<tests database>_<TEST_TOKEN>`) and cache prefix.
 */

require dirname(__DIR__, 2) . '/vendor/codeigniter4/framework/system/Test/bootstrap.php';

// Cached values of an earlier run (throttle counters) must not leak into this one.
foreach (glob(WRITEPATH . 'cache/' . config(Cache::class)->prefix . '*') ?: [] as $file) {
    @unlink($file);
}

(static function (): void {
    $config = config(Database::class)->tests;

    if (($config['DBDriver'] ?? '') !== 'MySQLi' || ($config['database'] ?? '') === '') {
        return;
    }

    $name    = str_replace('`', '', (string) $config['database']);
    $charset = preg_replace('/\W/', '', (string) ($config['charset'] ?? 'utf8mb4'));
    $collate = preg_replace('/\W/', '', (string) ($config['DBCollat'] ?? 'utf8mb4_unicode_ci'));

    // mysqli throws by default and CodeIgniter relies on that: never change mysqli_report() here.
    try {
        $link = new mysqli(
            (string) $config['hostname'],
            (string) $config['username'],
            (string) $config['password'],
            '',
            (int) ($config['port'] ?? 3306),
        );
        $link->query("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET {$charset} COLLATE {$collate}");

        // Start every run from an empty database, as CI does: leftovers of an aborted run
        // (a table without its migrations row) would otherwise break the first migrate.
        $link->select_db($name);
        $link->query('SET FOREIGN_KEY_CHECKS = 0');

        foreach ($link->query('SHOW FULL TABLES')->fetch_all() as [$table, $type]) {
            $link->query(($type === 'VIEW' ? 'DROP VIEW' : 'DROP TABLE') . ' `' . str_replace('`', '', $table) . '`');
        }
        $link->close();
    } catch (mysqli_sql_exception) {
        // No server or no CREATE right: the first database test reports the real error.
    }
})();
