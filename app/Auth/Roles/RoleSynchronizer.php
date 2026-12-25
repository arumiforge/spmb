<?php

declare(strict_types=1);

namespace App\Auth\Roles;

use App\Central\Models\School;
use App\Platform\Permissions\PermissionRegistry;
use Illuminate\Support\Facades\DB;
use LogicException;
use Spatie\Permission\PermissionRegistrar;

/**
 * Writes the permissions of the PermissionRegistry and the roles of SchoolRoles into the current school's database
 * (D-208). Idempotent: run at school creation, after every school migration and by `spmb:roles:sync`. Permissions or
 * roles no longer in code stay (users may still hold them) and are reported by the command; nothing checks them.
 */
final readonly class RoleSynchronizer
{
    public const string GUARD = 'web';

    public function __construct(
        private PermissionRegistry $registry,
        private SchoolRoles $roles,
        private PermissionRegistrar $registrar,
    ) {}

    /**
     * Synchronises the roles of one school, making it current for the duration.
     *
     * @return array{permissions: int, roles: int, unknown_permissions: list<string>, unknown_roles: list<string>}
     */
    public function syncSchool(School $school): array
    {
        /** @var array{permissions: int, roles: int, unknown_permissions: list<string>, unknown_roles: list<string>} */
        return $school->execute(fn (): array => $this->sync());
    }

    /**
     * @return array{permissions: int, roles: int, unknown_permissions: list<string>, unknown_roles: list<string>}
     */
    public function sync(): array
    {
        if (! School::current() instanceof School) {
            throw new LogicException('Roles are synchronised inside a school; make one current first.');
        }

        DB::connection('tenant')->transaction(function (): void {
            // One synchronisation at a time per school database: two at once would add the same role permission twice.
            DB::connection('tenant')->select('select pg_advisory_xact_lock(hashtext(?))', ['spmb.roles']);

            foreach ($this->registry->keys() as $key) {
                Permission::query()->firstOrCreate(['name' => $key, 'guard_name' => self::GUARD]);
            }

            foreach ($this->roles->all() as $name => $permissions) {
                $role = Role::query()->firstOrCreate(['name' => $name, 'guard_name' => self::GUARD]);
                $role->syncPermissions($permissions);
            }
        });

        $this->registrar->forgetCachedPermissions();

        $knownRoles = array_map(fn (SchoolRole $role): string => $role->value, SchoolRole::cases());

        /** @var list<string> $unknownPermissions */
        $unknownPermissions = Permission::query()->whereNotIn('name', $this->registry->keys())->orderBy('name')->pluck('name')->all();
        /** @var list<string> $unknownRoles */
        $unknownRoles = Role::query()->whereNotIn('name', $knownRoles)->orderBy('name')->pluck('name')->all();

        return [
            'permissions' => count($this->registry->keys()),
            'roles' => count($knownRoles),
            'unknown_permissions' => $unknownPermissions,
            'unknown_roles' => $unknownRoles,
        ];
    }
}
