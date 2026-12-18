<?php

declare(strict_types=1);

namespace App\Auth;

use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;
use Laravel\Passkeys\Passkeys;

/**
 * Sign-in foundation (R5, D-206, D-207). Fortify and laravel/passkeys bring their own routes (login, register,
 * user/*, passkeys/*, two-factor-*); SPMB registers its own host-bound auth routes (app/Auth/routes.php) instead,
 * so the package routes are switched off here, before the packages boot. Fortify is used for its two-step
 * actions and secrets only.
 */
final class AuthServiceProvider extends ServiceProvider
{
    /**
     * Recovery-code letters without look-alikes (0/O, 1/I/L), so a printed code is easy to type back.
     */
    private const string RECOVERY_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public function register(): void
    {
        Fortify::ignoreRoutes();
        Passkeys::ignoreRoutes();
    }

    public function boot(): void
    {
        // Two-step verification is on only once the first code is confirmed (D-207).
        config(['fortify-options.two-factor-authentication' => ['confirm' => true, 'confirmPassword' => false]]);

        Fortify::generateRecoveryCodesUsing(static fn (): string => self::recoveryCode());

        $this->loadRoutesFrom(__DIR__.'/routes.php');
    }

    /**
     * A one-time recovery code such as `K7M2Q-XR4PA`.
     */
    public static function recoveryCode(): string
    {
        $code = '';

        for ($i = 0; $i < 10; $i++) {
            $code .= self::RECOVERY_ALPHABET[random_int(0, strlen(self::RECOVERY_ALPHABET) - 1)];
        }

        return substr($code, 0, 5).'-'.substr($code, 5);
    }
}
