<?php

declare(strict_types=1);

namespace App\Modules\Pengguna\Actions;

use App\Auth\Roles\SchoolRole;
use App\Auth\TemporaryPassword;
use App\Models\User;
use App\Modules\Pengguna\Policies\UserPolicy;
use App\Modules\Pengguna\Support\InterviewAccess;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\AuditLogger;
use App\Platform\Plans\PlanLimitKey;
use App\Platform\Plans\PlanLimits;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Changes to staff accounts made on the Pengguna pages (D-207, D-208). Authorisation is the caller's job
 * (UserPolicy); this class only writes. Every change is audited: account columns by the User model itself, roles
 * and the interview access (laravel-permission pivot rows, which the model does not see) by an explicit `updated`
 * row on the user with the old and new values.
 */
final readonly class UserAccounts
{
    public function __construct(
        private AuditLogger $audit,
        private PlanLimits $limits,
    ) {}

    /**
     * Active staff accounts (support users and deactivated accounts do not count, D-208).
     */
    public function staffCount(): int
    {
        return User::query()->staff()->active()->count();
    }

    /**
     * Whether the plan allows one more active staff account.
     */
    public function canAddStaff(): bool
    {
        return $this->limits->allows(PlanLimitKey::StaffAccounts, $this->staffCount() + 1);
    }

    /**
     * @param  array{name: string, username: string|null, email: string|null}  $fields
     * @param  list<SchoolRole>  $roles
     * @return array{0: User, 1: string} the account and its temporary password (shown once)
     */
    public function create(array $fields, array $roles, InterviewAccess $interview): array
    {
        $password = TemporaryPassword::generate();

        $user = DB::connection('tenant')->transaction(function () use ($fields, $roles, $interview, $password): User {
            $user = User::query()->create([
                ...$fields,
                'password' => $password,
                'password_change_required' => true,
            ]);

            $this->setAccess($user, $roles, $interview);

            return $user;
        });

        return [$user, $password];
    }

    /**
     * @param  array{name: string, username: string|null, email: string|null}  $fields
     * @param  list<SchoolRole>|null  $roles  null keeps the roles
     */
    public function update(User $user, array $fields, ?array $roles, ?InterviewAccess $interview): void
    {
        DB::connection('tenant')->transaction(function () use ($user, $fields, $roles, $interview): void {
            $user->fill($fields)->save();
            $this->setAccess($user, $roles, $interview);
        });
    }

    public function deactivate(User $user): void
    {
        $user->forceFill(['deactivated_at' => now(), 'remember_token' => Str::random(60)])->save();
    }

    public function activate(User $user): void
    {
        $user->forceFill(['deactivated_at' => null])->save();
    }

    /**
     * A new temporary password; the old one stops working and "remember me" sign-ins end.
     */
    public function resetPassword(User $user): string
    {
        $password = TemporaryPassword::generate();

        $user->forceFill([
            'password' => $password,
            'password_change_required' => true,
            'remember_token' => Str::random(60),
        ])->save();

        return $password;
    }

    /**
     * Switches two-step verification off for a user who lost their phone and recovery codes (D-207). A member of a
     * role that requires it is sent to set it up again at the next sign-in.
     */
    public function disableTwoFactor(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
    }

    /**
     * @param  list<SchoolRole>|null  $roles  null keeps the roles
     * @param  InterviewAccess|null  $interview  null keeps the interview access
     */
    private function setAccess(User $user, ?array $roles, ?InterviewAccess $interview): void
    {
        $old = [];
        $new = [];

        if ($roles !== null) {
            $before = $this->roleNames(UserPolicy::roles($user));
            $after = $this->roleNames($roles);

            if ($before !== $after) {
                $user->syncRoles($after);
                $old['roles'] = $before;
                $new['roles'] = $after;
            }
        }

        if ($interview instanceof InterviewAccess) {
            $before = InterviewAccess::of($user);

            if ($before !== $interview) {
                $user->revokePermissionTo([InterviewAccess::VIEW, InterviewAccess::EDIT]);

                if ($interview->permissions() !== []) {
                    $user->givePermissionTo($interview->permissions());
                }

                $old['interview_access'] = $before->value;
                $new['interview_access'] = $interview->value;
            }
        }

        if ($new !== []) {
            $user->unsetRelation('roles')->unsetRelation('permissions');
            $this->audit->school(AuditEvent::Updated, $user->getMorphClass(), $user->id, $old, $new);
        }
    }

    /**
     * @param  list<SchoolRole>  $roles
     * @return list<string>
     */
    private function roleNames(array $roles): array
    {
        return array_map(static fn (SchoolRole $role): string => $role->value, $roles);
    }
}
