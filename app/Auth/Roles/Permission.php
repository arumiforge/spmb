<?php

declare(strict_types=1);

namespace App\Auth\Roles;

use Illuminate\Database\Eloquent\Attributes\Connection;
use Spatie\Permission\Models\Permission as SpatiePermission;

/**
 * A permission of the current school (D-208); every name is a PermissionRegistry key.
 */
#[Connection('tenant')]
class Permission extends SpatiePermission {}
