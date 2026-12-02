<?php

namespace Tests\Support\Database;

use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\Fabricator;

/**
 * Drop-in replacement for DatabaseTestTrait with `$refresh = true` (D-113).
 *
 * Instead of rolling back and re-running every migration before each test (about 1.2 s
 * each), the database is migrated once per PHPUnit process and only the tables a test
 * touched are reset before the next one. Seeds still run before every test, as before.
 *
 * Keep the plain DatabaseTestTrait for tests that run migrations up/down themselves.
 */
trait FastDatabase
{
    use DatabaseTestTrait;

    protected function setUpMigrate()
    {
        // The connection is shared across tests: close a transaction a test left open and
        // forget cached table/field names (a few tests drop a column or table on purpose).
        while ($this->db->transDepth > 0 && $this->db->transRollback()) {
            // unwind nested levels down to the real rollback
        }
        $this->db->resetTransStatus()->resetDataCache();

        if ($this->migrate === false || $this->refresh !== true || $this->namespace !== null || $this->db->DBDriver !== 'MySQLi') {
            DatabaseSnapshot::forget();

            $this->setUpMigrateFully();

            return;
        }

        DatabaseSnapshot::prepare($this->db, function (): void {
            $this->migrateDatabase();
        });

        Fabricator::resetCounts();
    }

    private function setUpMigrateFully(): void
    {
        if ($this->refresh === true) {
            $this->regressDatabase();
            Fabricator::resetCounts();
        }

        $this->migrateDatabase();
    }
}
