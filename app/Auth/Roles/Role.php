<?php

declare(strict_types=1);

namespace App\Auth\Roles;

use Illuminate\Database\Eloquent\Attributes\Connection;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * A school role (D-208), in the current school's database. Written from code by RoleSynchronizer.
 */
#[Connection('tenant')]
class Role extends SpatieRole {}
