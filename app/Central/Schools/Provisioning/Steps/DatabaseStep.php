<?php

declare(strict_types=1);

namespace App\Central\Schools\Provisioning\Steps;

use App\Central\Models\School;
use App\Central\Schools\Provisioning\Models\ProvisioningRun;
use App\Central\Schools\Provisioning\ProvisioningStep;
use App\Tenancy\SchoolDatabaseManager;

/**
 * The school's own database, cloned from the tenant template (D-165). A database that already exists (a retry)
 * is kept; the wizard refuses a slug whose database name is taken, so it is this school's.
 */
final readonly class DatabaseStep implements ProvisioningStep
{
    public function __construct(private SchoolDatabaseManager $databases) {}

    public function key(): string
    {
        return 'database';
    }

    public function label(): string
    {
        return 'Database sekolah';
    }

    public function run(School $school, ProvisioningRun $run): string
    {
        $database = $school->getDatabaseName();

        if ($this->databases->exists($database)) {
            return "Database {$database} already exists; kept.";
        }

        $this->databases->ensureTemplate();
        $this->databases->create($database);

        return "Database {$database} created from template {$this->databases->template()}.";
    }
}
