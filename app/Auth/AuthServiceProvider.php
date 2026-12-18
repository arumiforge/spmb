<?php

declare(strict_types=1);

namespace App\Auth;

use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;
use Laravel\Passkeys\Passkeys;

/**
 * Sign-in foundation (R5, D-206). Fortify and laravel/passkeys bring their own routes (login, register, user/*,
 * passkeys/*, two-factor-*); SPMB registers its own host-bound auth routes instead, so the package routes are
 * switched off here, before the packages boot.
 */
final class AuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Fortify::ignoreRoutes();
        Passkeys::ignoreRoutes();
    }
}
