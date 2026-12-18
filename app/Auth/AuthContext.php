<?php

declare(strict_types=1);

namespace App\Auth;

use App\Auth\Passkeys\SchoolPasskey;
use App\Central\Models\PlatformPasskey;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Models\User;
use Closure;
use Illuminate\Auth\AuthManager;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Passkeys\Passkeys;
use Symfony\Component\HttpFoundation\Response;

/**
 * Global middleware right after IdentifySchool (D-206): chooses the sign-in guard from the host on every request.
 *
 * - a school host (a school is current): guard `web` (staff in the school database), broker `users`, passkeys of
 *   App\Models\User in the school's `passkeys`;
 * - a central host (no school): guard `platform` (Platform Admins), broker `platform_users`, passkeys in central
 *   `platform_passkeys`.
 *
 * It sets the default guard (`Auth::shouldUse`, used by `auth()`, policies and the audit actor resolver), Fortify's
 * guard and password broker, the passkey guard and models, the relying party id (the request host) and the allowed
 * origin (the request origin). Everything is set on every request (Octane workers keep static state) and put back
 * to the `web` defaults after the response; console commands and queue workers keep `web`.
 */
final class AuthContext
{
    public const string SCHOOL_GUARD = 'web';

    public const string PLATFORM_GUARD = 'platform';

    public const string SCHOOL_BROKER = 'users';

    public const string PLATFORM_BROKER = 'platform_users';

    public function handle(Request $request, Closure $next): Response
    {
        $this->refreshResolvedGuards();

        if (School::current() instanceof School) {
            self::useSchool($request);
        } else {
            self::usePlatform($request);
        }

        /** @var Response */
        return $next($request);
    }

    public function terminate(): void
    {
        self::reset();
    }

    /**
     * The guard of the current request: `web` on a school host, `platform` on a central host.
     */
    public static function guard(): string
    {
        $guard = config('auth.defaults.guard');

        return $guard === self::PLATFORM_GUARD ? self::PLATFORM_GUARD : self::SCHOOL_GUARD;
    }

    public static function isPlatform(): bool
    {
        return self::guard() === self::PLATFORM_GUARD;
    }

    public static function useSchool(?Request $request = null): void
    {
        self::apply(self::SCHOOL_GUARD, self::SCHOOL_BROKER, User::class, SchoolPasskey::class, $request);
    }

    public static function usePlatform(?Request $request = null): void
    {
        self::apply(self::PLATFORM_GUARD, self::PLATFORM_BROKER, PlatformUser::class, PlatformPasskey::class, $request);
    }

    /**
     * Back to the defaults of console commands and queue workers (`web`, relying party from `app.url`).
     */
    public static function reset(): void
    {
        self::useSchool();
    }

    /**
     * A session guard keeps the session store it was created with, but IdentifySchool gives each school its own
     * session store. A guard resolved before this request (a queued audit, a test, a long-lived worker) would sign in
     * into a stale store, so resolved guards are rebuilt on the request's store; a user set on them directly (tests'
     * actingAs) is kept. Octane forgets the guards after every request as well.
     */
    private function refreshResolvedGuards(): void
    {
        $auth = Auth::getFacadeRoot();

        if (! $auth instanceof AuthManager || ! $auth->hasResolvedGuards()) {
            return;
        }

        $users = [];

        foreach ([self::SCHOOL_GUARD, self::PLATFORM_GUARD] as $name) {
            $guard = $auth->guard($name);

            if ($guard instanceof SessionGuard && $guard->getUser() instanceof Authenticatable) {
                $users[$name] = $guard->getUser();
            }
        }

        $auth->forgetGuards();

        foreach ($users as $name => $user) {
            $auth->guard($name)->setUser($user);
        }
    }

    /**
     * @param  class-string<User|PlatformUser>  $userModel
     * @param  class-string<SchoolPasskey|PlatformPasskey>  $passkeyModel
     */
    private static function apply(string $guard, string $broker, string $userModel, string $passkeyModel, ?Request $request): void
    {
        Auth::shouldUse($guard);

        $url = config('app.url');
        $url = is_string($url) ? $url : 'http://localhost';
        $host = $request instanceof Request ? $request->getHost() : (string) parse_url($url, PHP_URL_HOST);
        $origin = $request instanceof Request ? $request->getSchemeAndHttpHost() : rtrim($url, '/');

        config([
            'auth.defaults.passwords' => $broker,
            'fortify.guard' => $guard,
            'fortify.passwords' => $broker,
            'passkeys.guard' => $guard,
            'passkeys.relying_party_id' => $host,
            'passkeys.allowed_origins' => [$origin],
        ]);

        Passkeys::useUserModel($userModel);
        Passkeys::usePasskeyModel($passkeyModel);
    }
}
