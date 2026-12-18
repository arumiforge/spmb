<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Auth\AuthContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Laravel\Passkeys\Passkeys;

/**
 * Test-only routes on every host (registered inside a test, never in the app): sign in by id with the guard of the
 * host, and report the guard context and who is signed in.
 */
final class AuthProbeRoutes
{
    public const string LOGIN = '/_test/auth/login/{id}';

    public const string WHOAMI = '/_test/auth/whoami';

    public static function register(): void
    {
        Route::middleware('web')->group(static function (): void {
            Route::get(self::LOGIN, static function (int $id): JsonResponse {
                Auth::guard()->loginUsingId($id);

                return response()->json(['id' => Auth::id()]);
            });

            Route::get(self::WHOAMI, static function (): JsonResponse {
                $user = Auth::user();

                return response()->json([
                    'guard' => AuthContext::guard(),
                    'id' => $user?->getAuthIdentifier(),
                    'class' => $user === null ? null : $user::class,
                    'web' => Auth::guard(AuthContext::SCHOOL_GUARD)->check(),
                    'platform' => Auth::guard(AuthContext::PLATFORM_GUARD)->check(),
                    'fortify_guard' => config('fortify.guard'),
                    'passwords' => config('fortify.passwords'),
                    'passkeys_guard' => config('passkeys.guard'),
                    'relying_party_id' => config('passkeys.relying_party_id'),
                    'allowed_origins' => config('passkeys.allowed_origins'),
                    'passkey_user_model' => Passkeys::userModel(),
                    'passkey_model' => Passkeys::passkeyModel(),
                ]);
            });
        });

        Route::getRoutes()->refreshNameLookups();
    }

    public static function login(int $id): string
    {
        return str_replace('{id}', (string) $id, self::LOGIN);
    }
}
