<?php

declare(strict_types=1);

namespace App\Central\Schools\Provisioning\Steps;

use App\Auth\Roles\RoleSynchronizer;
use App\Central\Models\School;
use App\Central\Schools\Provisioning\Models\ProvisioningRun;
use App\Central\Schools\Provisioning\ProvisioningStep;

/**
 * The school's roles and permissions from the permission registry (D-207).
 */
final readonly class RolesStep implements ProvisioningStep
{
    public function __construct(private RoleSynchronizer $roles) {}

    public function key(): string
    {
        return 'roles';
    }

    public function label(): string
    {
        return 'Peran dan hak akses';
    }

    public function run(School $school, ProvisioningRun $run): string
    {
        $result = $this->roles->syncSchool($school);

        return "Roles synchronised: {$result['roles']} roles, {$result['permissions']} permissions.";
    }
}
