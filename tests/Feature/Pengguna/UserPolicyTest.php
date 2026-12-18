<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Models\User;
use App\Modules\Pengguna\Policies\UserPolicy;
use Illuminate\Auth\Access\Response;
use Tests\Support\StaffAccounts;

/**
 * The D-208 rules of UserPolicy, one by one (inside a school: roles and permissions live in its database).
 */
function userPolicy(): UserPolicy
{
    return new UserPolicy;
}

function deniedByPolicy(Response $response, string $key): void
{
    expect($response->denied())->toBeTrue()
        ->and($response->message())->toBe(__('Pengguna.'.$key));
}

beforeEach(function (): void {
    school('a');
});

it('lets pengguna.view list and pengguna.create add accounts', function (): void {
    $viewer = StaffAccounts::make(permissions: ['pengguna.view']);
    $creator = StaffAccounts::make(permissions: ['pengguna.view', 'pengguna.create']);

    expect(userPolicy()->viewAny($viewer))->toBeTrue()
        ->and(userPolicy()->create($viewer))->toBeFalse()
        ->and(userPolicy()->create($creator))->toBeTrue()
        ->and(userPolicy()->viewAny(StaffAccounts::make(SchoolRole::Panitia)))->toBeFalse();
});

it('never lets anyone manage a support user', function (): void {
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $support = User::factory()->support(7)->create();

    deniedByPolicy(userPolicy()->update($admin, $support), 'policy.noPermission');
    deniedByPolicy(userPolicy()->deactivate($admin, $support), 'policy.noPermission');
});

it('needs pengguna.edit to change an account', function (): void {
    $target = StaffAccounts::make(SchoolRole::Panitia);

    deniedByPolicy(userPolicy()->update(StaffAccounts::make(permissions: ['pengguna.view']), $target), 'policy.noPermission');
    expect(userPolicy()->update(StaffAccounts::make(SchoolRole::AdminSekolah), $target)->allowed())->toBeTrue();
});

it('gives the Super Admin role only with pengguna.kelola-admin', function (): void {
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);

    deniedByPolicy(userPolicy()->giveRole($admin, SchoolRole::SuperAdmin), 'policy.superAdminRole');
    expect(userPolicy()->giveRole($admin, SchoolRole::Bendahara)->allowed())->toBeTrue()
        ->and(userPolicy()->giveRole($owner, SchoolRole::SuperAdmin)->allowed())->toBeTrue();
});

it('keeps Super Admin accounts for pengguna.kelola-admin holders', function (): void {
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);
    StaffAccounts::make(SchoolRole::SuperAdmin);
    $target = StaffAccounts::make(SchoolRole::SuperAdmin);

    deniedByPolicy(userPolicy()->update($admin, $target), 'policy.superAdminAccount');
    deniedByPolicy(userPolicy()->deactivate($admin, $target), 'policy.superAdminAccount');
    deniedByPolicy(userPolicy()->resetPassword($admin, $target), 'policy.superAdminAccount');
    expect(userPolicy()->update($owner, $target)->allowed())->toBeTrue()
        ->and(userPolicy()->deactivate($owner, $target)->allowed())->toBeTrue();
});

it('does not let anyone change their own roles or interview access', function (): void {
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);

    deniedByPolicy(userPolicy()->setRoles($owner, $owner, [SchoolRole::SuperAdmin, SchoolRole::Bendahara]), 'policy.ownRoles');
    deniedByPolicy(userPolicy()->setInterviewAccess($owner, $owner), 'policy.ownInterview');
});

it('checks every added or removed role', function (): void {
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $target = StaffAccounts::make(SchoolRole::Panitia);

    expect(userPolicy()->setRoles($admin, $target, [SchoolRole::Bendahara])->allowed())->toBeTrue();
    deniedByPolicy(userPolicy()->setRoles($admin, $target, [SchoolRole::Panitia, SchoolRole::SuperAdmin]), 'policy.superAdminRole');
});

it('keeps the last active Super Admin', function (): void {
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);
    $manager = StaffAccounts::make(SchoolRole::AdminSekolah, permissions: ['pengguna.kelola-admin']);
    StaffAccounts::make(SchoolRole::SuperAdmin, attributes: ['deactivated_at' => now()]);
    User::factory()->support(7)->create()->assignRole(SchoolRole::SuperAdmin->value);

    expect(UserPolicy::isLastActiveSuperAdmin($owner))->toBeTrue();
    deniedByPolicy(userPolicy()->deactivate($manager, $owner), 'policy.lastSuperAdmin');
    deniedByPolicy(userPolicy()->setRoles($manager, $owner, [SchoolRole::AdminSekolah]), 'policy.lastSuperAdmin');

    StaffAccounts::make(SchoolRole::SuperAdmin);

    expect(UserPolicy::isLastActiveSuperAdmin($owner))->toBeFalse()
        ->and(userPolicy()->deactivate($manager, $owner)->allowed())->toBeTrue()
        ->and(userPolicy()->setRoles($manager, $owner, [SchoolRole::AdminSekolah])->allowed())->toBeTrue();
});

it('does not let anyone deactivate themselves', function (): void {
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);

    deniedByPolicy(userPolicy()->deactivate($owner, $owner), 'policy.self');
});

it('needs pengguna.delete to deactivate or reactivate, and the right current state', function (): void {
    $editor = StaffAccounts::make(permissions: ['pengguna.view', 'pengguna.edit']);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $active = StaffAccounts::make(SchoolRole::Panitia);
    $inactive = StaffAccounts::make(SchoolRole::Panitia, attributes: ['deactivated_at' => now()]);

    deniedByPolicy(userPolicy()->deactivate($editor, $active), 'policy.noPermission');
    deniedByPolicy(userPolicy()->activate($editor, $inactive), 'policy.noPermission');
    deniedByPolicy(userPolicy()->deactivate($admin, $inactive), 'policy.alreadyInactive');
    deniedByPolicy(userPolicy()->activate($admin, $active), 'policy.alreadyActive');
    expect(userPolicy()->deactivate($admin, $active)->allowed())->toBeTrue()
        ->and(userPolicy()->activate($admin, $inactive)->allowed())->toBeTrue();
});

it('resets passwords and switches off two-step verification of others only', function (): void {
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah, attributes: ['two_factor_secret' => 'JBSWY3DPEHPK3PXP']);
    $plain = StaffAccounts::make(SchoolRole::Panitia);
    $secured = StaffAccounts::make(SchoolRole::Panitia, attributes: ['two_factor_secret' => 'JBSWY3DPEHPK3PXP']);

    deniedByPolicy(userPolicy()->resetPassword($admin, $admin), 'policy.selfProfile');
    deniedByPolicy(userPolicy()->disableTwoFactor($admin, $admin), 'policy.selfProfile');
    deniedByPolicy(userPolicy()->disableTwoFactor($admin, $plain), 'policy.twoFactorOff');
    expect(userPolicy()->resetPassword($admin, $plain)->allowed())->toBeTrue()
        ->and(userPolicy()->disableTwoFactor($admin, $secured)->allowed())->toBeTrue();
});
