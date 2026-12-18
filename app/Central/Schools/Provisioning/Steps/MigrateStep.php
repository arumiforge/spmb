<?php

declare(strict_types=1);

namespace App\Central\Schools\Provisioning\Steps;

use App\Central\Models\School;
use App\Central\Schools\Provisioning\Models\ProvisioningRun;
use App\Central\Schools\Provisioning\ProvisioningStep;
use App\Tenancy\SchoolDatabaseManager;

/**
 * Runs the tenant migrations that the template did not have yet (none, usually).
 */
final readonly class MigrateStep implements ProvisioningStep
{
    public function __construct(private SchoolDatabaseManager $databases) {}

    public function key(): string
    {
        return 'migrate';
    }

    public function label(): string
    {
        return 'Struktur tabel';
    }

    public function run(School $school, ProvisioningRun $run): string
    {
        $this->databases->migrate($school->getDatabaseName());

        return 'Tenant migrations are up to date.';
    }
}
