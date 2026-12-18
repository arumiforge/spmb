<?php

declare(strict_types=1);

namespace App\Modules\Pengguna\Policies;

use App\Auth\Roles\SchoolRole;
use App\Models\User;
use App\Modules\Pengguna\Support\Copy;
use Illuminate\Auth\Access\Response;

/**
 * Who may manage which staff account (D-021, D-145, D-208). Checks are by permission; the Super Admin role is named
 * only where the rules are about that role itself:
 *
 * - list, add, change, deactivate: `pengguna.view`, `pengguna.create`, `pengguna.edit`, `pengguna.delete`;
 * - a Super Admin account, and the Super Admin role itself, need `pengguna.kelola-admin` as well;
 * - nobody deactivates their own account or changes their own roles or interview access (own password and two-step
 *   verification are changed in Profil);
 * - the last active Super Admin cannot lose the role or be deactivated;
 * - hidden support users (D-209) are never managed here.
 */
final class UserPolicy
{
    public const string VIEW = 'pengguna.view';

    public const string CREATE = 'pengguna.create';

    public const string EDIT = 'pengguna.edit';

    public const string DEACTIVATE = 'pengguna.delete';

    public const string MANAGE_ADMINS = 'pengguna.kelola-admin';

    public function viewAny(User $actor): bool
    {
        return $actor->can(self::VIEW);
    }

    public function create(User $actor): bool
    {
        return $actor->can(self::CREATE);
    }

    public function update(User $actor, User $target): Response
    {
        return $this->manage($actor, $target, self::EDIT);
    }

    /**
     * Whether `$actor` may give or take away `$role` (on any account).
     */
    public function giveRole(User $actor, SchoolRole $role): Response
    {
        if ($role === SchoolRole::SuperAdmin && ! $actor->can(self::MANAGE_ADMINS)) {
            return Response::deny(Copy::get('policy.superAdminRole'));
        }

        return Response::allow();
    }

    /**
     * Whether `$actor` may change the roles of `$target` from its current ones to `$roles`.
     *
     * @param  list<SchoolRole>  $roles
     */
    public function setRoles(User $actor, User $target, array $roles): Response
    {
        if ($this->isSelf($actor, $target)) {
            return Response::deny(Copy::get('policy.ownRoles'));
        }

        $allowed = $this->update($actor, $target);

        if ($allowed->denied()) {
            return $allowed;
        }

        $current = self::roles($target);
        foreach (SchoolRole::cases() as $role) {
            if (in_array($role, $current, true) === in_array($role, $roles, true)) {
                continue;
            }

            $given = $this->giveRole($actor, $role);

            if ($given->denied()) {
                return $given;
            }
        }

        if (in_array(SchoolRole::SuperAdmin, $current, true)
            && ! in_array(SchoolRole::SuperAdmin, $roles, true)
            && self::isLastActiveSuperAdmin($target)) {
            return Response::deny(Copy::get('policy.lastSuperAdmin'));
        }

        return Response::allow();
    }

    public function setInterviewAccess(User $actor, User $target): Response
    {
        if ($this->isSelf($actor, $target)) {
            return Response::deny(Copy::get('policy.ownInterview'));
        }

        return $this->update($actor, $target);
    }

    public function deactivate(User $actor, User $target): Response
    {
        if ($this->isSelf($actor, $target)) {
            return Response::deny(Copy::get('policy.self'));
        }

        if (! $target->isActive()) {
            return Response::deny(Copy::get('policy.alreadyInactive'));
        }

        $allowed = $this->manage($actor, $target, self::DEACTIVATE);

        if ($allowed->allowed() && self::isLastActiveSuperAdmin($target)) {
            return Response::deny(Copy::get('policy.lastSuperAdmin'));
        }

        return $allowed;
    }

    public function activate(User $actor, User $target): Response
    {
        if ($target->isActive()) {
            return Response::deny(Copy::get('policy.alreadyActive'));
        }

        return $this->manage($actor, $target, self::DEACTIVATE);
    }

    public function resetPassword(User $actor, User $target): Response
    {
        if ($this->isSelf($actor, $target)) {
            return Response::deny(Copy::get('policy.selfProfile'));
        }

        return $this->manage($actor, $target, self::EDIT);
    }

    public function disableTwoFactor(User $actor, User $target): Response
    {
        if ($this->isSelf($actor, $target)) {
            return Response::deny(Copy::get('policy.selfProfile'));
        }

        if ($target->two_factor_secret === null) {
            return Response::deny(Copy::get('policy.twoFactorOff'));
        }

        return $this->manage($actor, $target, self::EDIT);
    }

    /**
     * Roles of `$user` that the code knows, in SchoolRole order.
     *
     * @return list<SchoolRole>
     */
    public static function roles(User $user): array
    {
        $names = $user->getRoleNames()->all();

        return array_values(array_filter(SchoolRole::cases(), static fn (SchoolRole $role): bool => in_array($role->value, $names, true)));
    }

    /**
     * Whether `$user` is an active Super Admin and no other active staff member is one.
     */
    public static function isLastActiveSuperAdmin(User $user): bool
    {
        if (! $user->isActive() || ! $user->hasRole(SchoolRole::SuperAdmin->value)) {
            return false;
        }

        return ! User::query()
            ->staff()
            ->active()
            ->role(SchoolRole::SuperAdmin->value)
            ->whereKeyNot($user->getKey())
            ->exists();
    }

    private function manage(User $actor, User $target, string $permission): Response
    {
        if ($target->isSupportUser() || ! $actor->can($permission)) {
            return Response::deny(Copy::get('policy.noPermission'));
        }

        if ($target->hasRole(SchoolRole::SuperAdmin->value) && ! $actor->can(self::MANAGE_ADMINS)) {
            return Response::deny(Copy::get('policy.superAdminAccount'));
        }

        return Response::allow();
    }

    private function isSelf(User $actor, User $target): bool
    {
        return $actor->is($target);
    }
}
