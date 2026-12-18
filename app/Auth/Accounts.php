<?php

declare(strict_types=1);

namespace App\Auth;

use App\Auth\Roles\SchoolRole;
use App\Auth\Roles\TwoFactorRoles;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Models\User;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\AuditLogger;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * The accounts of the current host (D-206): school staff (`users`, guard `web`) on a school host, Platform Admins
 * (`platform_users`, guard `platform`) on a central host. Sign-in, the two-step check and the account middleware go
 * through here, so they work the same on both hosts.
 */
final class Accounts
{
    /**
     * The signed-in account of the current host (school staff on a school host, Platform Admin on a central host).
     */
    public static function current(): User|PlatformUser|null
    {
        // Decided by the host, not by the default guard: `auth:web` on a school route switches the default guard
        // before `school` answers 404 on a central host. A school account never counts there, or the reverse.
        if (! School::current() instanceof School) {
            $user = Auth::guard(AuthContext::PLATFORM_GUARD)->user();

            return $user instanceof PlatformUser ? $user : null;
        }

        $user = Auth::guard(AuthContext::SCHOOL_GUARD)->user();

        return $user instanceof User ? $user : null;
    }

    /**
     * Finds an account by email (any letter case) or username, as typed in the one sign-in field. Support users
     * never sign in with a password (D-209), so they are never found.
     */
    public static function findForSignIn(string $login): User|PlatformUser|null
    {
        $login = Str::lower(trim($login));

        if ($login === '') {
            return null;
        }

        $match = static function (Builder $query) use ($login): void {
            $query->whereRaw('lower(email) = ?', [$login])->orWhere('username', $login);
        };

        if (AuthContext::isPlatform()) {
            return PlatformUser::query()->where($match)->first();
        }

        return User::query()->staff()->where($match)->first();
    }

    /**
     * An account by id for the pending two-step check of the current guard.
     */
    public static function find(int $id): User|PlatformUser|null
    {
        return AuthContext::isPlatform()
            ? PlatformUser::query()->find($id)
            : User::query()->staff()->find($id);
    }

    /**
     * Where a signed-in account lands: the staff dashboard on a school host, the platform home on a central host.
     */
    public static function home(): string
    {
        return AuthContext::isPlatform() ? url('/') : route('dasbor');
    }

    public static function isSupport(Authenticatable $user): bool
    {
        return $user instanceof User && $user->isSupportUser();
    }

    /**
     * Whether the account must have two-step verification on (D-207): every Platform Admin, and school staff with
     * a role listed in `security.two_factor_required_roles`, Super Admin always included (`TwoFactorRoles`).
     */
    public static function requiresTwoFactor(User|PlatformUser $user): bool
    {
        if ($user instanceof PlatformUser) {
            return true;
        }

        if ($user->isSupportUser() || ! School::current() instanceof School) {
            return false;
        }

        $roles = array_map(
            static fn (SchoolRole $role): string => $role->value,
            resolve(TwoFactorRoles::class)->required(),
        );

        return $user->hasAnyRole($roles);
    }

    public static function hasTwoFactor(User|PlatformUser $user): bool
    {
        return $user->two_factor_secret !== null && $user->two_factor_confirmed_at !== null;
    }

    /**
     * Bookkeeping after a completed sign-in: the last sign-in time (not audited as a change) and a `signed_in` row
     * in the school's audit log (staff) or the central one (Platform Admins).
     */
    public static function signedIn(User|PlatformUser $user, string $method): void
    {
        $user->forceFill(['last_login_at' => now()])->saveQuietly();

        self::audit(AuditEvent::SignedIn, $user, ['method' => $method]);
    }

    public static function signedOut(User|PlatformUser $user, string $reason = 'keluar'): void
    {
        self::audit(AuditEvent::SignedOut, $user, ['reason' => $reason]);
    }

    /**
     * @param  array<string, string>  $details
     */
    private static function audit(AuditEvent $event, User|PlatformUser $user, array $details): void
    {
        $logger = resolve(AuditLogger::class);

        if ($user instanceof PlatformUser) {
            $logger->central($event, $user->getMorphClass(), $user->id, null, $details, actor: $user->auditActor());

            return;
        }

        $logger->school($event, $user->getMorphClass(), $user->id, null, $details, $user->auditActor());
    }
}
