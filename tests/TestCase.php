<?php

declare(strict_types=1);

namespace Tests;

use App\Central\Models\School;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Tests\Support\TestEnvironment;
use Tests\Support\TestSchools;

/**
 * Base test case (rewrite plan §9.2): per-worker PostgreSQL databases (see Tests\Support\TestEnvironment) and a
 * transaction on the `central` connection around every test. School databases are real (not transactional):
 * `school('a')` empties its tables at the first use in a test. Tests that need real commits on central call
 * `$this->withoutCentralTransaction()`.
 */
abstract class TestCase extends BaseTestCase
{
    private bool $centralTransaction = false;

    public function createApplication(): Application
    {
        TestEnvironment::apply();

        /** @var Application */
        return parent::createApplication();
    }

    protected function setUp(): void
    {
        parent::setUp();

        TestEnvironment::prepareWorker($this->app);

        // Full HTML pages render the Vite tags; CI runs the PHP suite without a build (no public/build/manifest.json).
        $this->withoutVite();
        TestSchools::reset();

        DB::connection('central')->beginTransaction();
        $this->centralTransaction = true;

        $this->beforeApplicationDestroyed(function (): void {
            School::forgetCurrent();

            if ($this->centralTransaction) {
                $this->rollBackCentral();
            }

            TestSchools::reset();

            foreach (array_keys(DB::getConnections()) as $name) {
                DB::disconnect($name);
            }
        });
    }

    /**
     * Ends the central transaction early (the test then cleans up after itself).
     */
    protected function withoutCentralTransaction(): void
    {
        $this->rollBackCentral();
        $this->centralTransaction = false;
    }

    private function rollBackCentral(): void
    {
        $central = DB::connection('central');

        while ($central->transactionLevel() > 0) {
            $central->rollBack();
        }
    }
}
