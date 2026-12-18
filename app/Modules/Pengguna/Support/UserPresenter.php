<?php

declare(strict_types=1);

namespace App\Modules\Pengguna\Support;

use App\Auth\Roles\SchoolRole;
use App\Models\User;
use App\Modules\Pengguna\Policies\UserPolicy;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Page props of the Pengguna pages (types in app/Modules/Pengguna/Pages/types.ts). Never sends secrets: no password
 * hash, two-factor secret or recovery codes; the interview access is a level, not interview data.
 */
final class UserPresenter
{
    /**
     * A row of the list.
     *
     * @return array<string, mixed>
     */
    public static function row(User $user, User $actor): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'roles' => self::roleLabels(UserPolicy::roles($user)),
            'active' => $user->isActive(),
            'twoFactor' => $user->two_factor_confirmed_at !== null,
            'interview' => InterviewAccess::of($user)->value,
            'lastLoginAt' => $user->last_login_at?->toIso8601String(),
            'isSelf' => $actor->is($user),
            'canEdit' => Gate::forUser($actor)->allows('update', $user),
        ];
    }

    /**
     * The account on the edit page, with what the person looking may do to it.
     *
     * @return array<string, mixed>
     */
    public static function account(User $user, User $actor): array
    {
        $gate = Gate::forUser($actor);
        $roles = UserPolicy::roles($user);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'roles' => array_map(static fn (SchoolRole $role): string => $role->value, $roles),
            'roleLabels' => self::roleLabels($roles),
            'active' => $user->isActive(),
            'twoFactor' => $user->two_factor_secret !== null,
            'interview' => InterviewAccess::of($user)->value,
            'lastLoginAt' => $user->last_login_at?->toIso8601String(),
            'isSelf' => $actor->is($user),
            'abilities' => [
                'update' => self::ability($gate->inspect('update', $user)),
                'roles' => self::ability($gate->inspect('setRoles', [$user, $roles])),
                'interview' => self::ability($gate->inspect('setInterviewAccess', $user)),
                'deactivate' => self::ability($gate->inspect('deactivate', $user)),
                'activate' => self::ability($gate->inspect('activate', $user)),
                'resetPassword' => self::ability($gate->inspect('resetPassword', $user)),
                'disableTwoFactor' => self::ability($gate->inspect('disableTwoFactor', $user)),
            ],
        ];
    }

    /**
     * Roles the person looking may choose from. Super Admin is offered only to holders of `pengguna.kelola-admin`
     * (D-145); on an account that already has it, it is shown but cannot be changed.
     *
     * @param  list<SchoolRole>  $held  roles of the account being edited
     * @return list<array{value: string, label: string, description: string, locked: bool}>
     */
    public static function roleOptions(User $actor, array $held = []): array
    {
        $gate = Gate::forUser($actor);
        $options = [];

        foreach (SchoolRole::cases() as $role) {
            $locked = $gate->denies('giveRole', [User::class, $role]);

            if ($locked && ! in_array($role, $held, true)) {
                continue;
            }

            $options[] = [
                'value' => $role->value,
                'label' => $role->label(),
                'description' => $role->description(),
                'locked' => $locked,
            ];
        }

        return $options;
    }

    /**
     * @param  list<SchoolRole>  $roles
     * @return list<string>
     */
    public static function roleLabels(array $roles): array
    {
        return array_map(static fn (SchoolRole $role): string => $role->label(), $roles);
    }

    /**
     * @return array{allowed: bool, reason: string|null}
     */
    private static function ability(Response $response): array
    {
        return ['allowed' => $response->allowed(), 'reason' => $response->allowed() ? null : $response->message()];
    }
}
