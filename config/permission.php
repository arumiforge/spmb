<?php

declare(strict_types=1);

use App\Auth\Roles\Permission;
use App\Auth\Roles\Role;
use Spatie\Permission\DefaultTeamResolver;

/*
 * spatie/laravel-permission (D-167, D-208). Roles and permissions live in each school's database (models on the
 * `tenant` connection, no teams). The permission cache uses the default store, whose keys are prefixed with the
 * current school's id (App\Tenancy\Tasks\PrefixCacheTask); App\Tenancy\Tasks\ResetPermissionsTask drops the
 * registrar's in-memory copy whenever the current school changes, so one school's roles never answer for another.
 */
return [
    'models' => [
        'permission' => Permission::class,
        'role' => Role::class,
        'team' => null,
        'default_model' => null,
    ],

    'table_names' => [
        'roles' => 'roles',
        'permissions' => 'permissions',
        'model_has_permissions' => 'model_has_permissions',
        'model_has_roles' => 'model_has_roles',
        'role_has_permissions' => 'role_has_permissions',
    ],

    'column_names' => [
        'role_pivot_key' => null,
        'permission_pivot_key' => null,
        'model_morph_key' => 'model_id',
        'team_foreign_key' => 'team_id',
    ],

    'register_permission_check_method' => true,

    // Octane: clear the loaded permissions after every request (ResetPermissionsTask also does on a school switch).
    'register_octane_reset_listener' => true,

    'events_enabled' => false,

    'teams' => false,

    'team_resolver' => DefaultTeamResolver::class,

    'use_passport_client_credentials' => false,

    'display_permission_in_exception' => false,

    'display_role_in_exception' => false,

    'enable_wildcard_permission' => false,

    'cache' => [
        'expiration_time' => DateInterval::createFromDateString('24 hours'),
        'key' => 'spmb.permission.cache',
        'store' => 'default',
    ],
];
