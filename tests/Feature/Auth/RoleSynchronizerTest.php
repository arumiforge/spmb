<?php

declare(strict_types=1);

use App\Auth\Roles\Permission;
use App\Auth\Roles\Role;
use App\Auth\Roles\RoleSynchronizer;
use App\Auth\Roles\SchoolRole;
use App\Auth\Roles\SchoolRoles;
use App\Central\Models\School;
use App\Models\User;
use App\Platform\Permissions\PermissionRegistry;

it('writes every registry permission and every role into the school, idempotently', function (): void {
    school('a');
    $synchronizer = resolve(RoleSynchronizer::class);

    $first = $synchronizer->sync();
    $second = $synchronizer->sync();

    expect($first)->toBe($second)
        ->and(Permission::query()->count())->toBe(count(resolve(PermissionRegistry::class)->keys()))
        ->and(Role::query()->orderBy('name')->pluck('name')->all())
        ->toBe(collect(SchoolRole::cases())->map->value->sort()->values()->all());

    foreach (resolve(SchoolRoles::class)->all() as $name => $permissions) {
        $role = Role::findByName($name, RoleSynchronizer::GUARD);

        expect($role->permissions->pluck('name')->sort()->values()->all())->toBe(collect($permissions)->sort()->values()->all());
    }

    expect(Permission::findByName('wawancara.view', RoleSynchronizer::GUARD)->roles)->toBeEmpty();
});

it('puts back a permission removed from a role and keeps roles that are not in code', function (): void {
    school('a');
    $synchronizer = resolve(RoleSynchronizer::class);
    $synchronizer->sync();

    Role::findByName(SchoolRole::Panitia->value, RoleSynchronizer::GUARD)->revokePermissionTo('kartu.cetak');
    Role::query()->create(['name' => 'lama', 'guard_name' => RoleSynchronizer::GUARD]);

    $user = User::factory()->create();
    $user->assignRole(SchoolRole::Panitia->value);

    $result = $synchronizer->sync();

    expect($user->fresh()?->can('kartu.cetak'))->toBeTrue()
        ->and($result['unknown_roles'])->toBe(['lama']);
});

it('refuses to run without a current school', function (): void {
    School::forgetCurrent();

    expect(fn (): array => resolve(RoleSynchronizer::class)->sync())->toThrow(LogicException::class);
});

it('syncs the given schools with spmb:roles:sync and leaves the others alone', function (): void {
    $a = school('a', makeCurrent: false);
    $b = school('b', makeCurrent: false);

    $this->artisan('spmb:roles:sync', ['--school' => [$a->slug]])->assertSuccessful();

    expect($a->execute(static fn (): int => Role::query()->count()))->toBe(count(SchoolRole::cases()))
        ->and($b->execute(static fn (): int => Role::query()->count()))->toBe(0);

    $this->artisan('spmb:roles:sync', ['--school' => ['tidak-ada']])->assertFailed();
});

it('syncs roles after migrating schools', function (): void {
    $a = school('a', makeCurrent: false);

    $this->artisan('spmb:school:migrate', ['slug' => [$a->slug]])->assertSuccessful();

    expect($a->execute(static fn (): int => Role::query()->count()))->toBe(count(SchoolRole::cases()));
});
