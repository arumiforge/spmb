<?php

declare(strict_types=1);

namespace App\Auth\Http\Middleware;

use App\Auth\Accounts;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * An account with a temporary password (set by an admin or by a reset) may open only the password-change page
 * and sign out until it picks its own password (D-206). Support users never have a password of their own.
 */
final class EnsurePasswordChanged
{
    /** Paths the account may still open. */
    public const array ALLOWED = ['ganti-kata-sandi', 'keluar'];

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Accounts::current();

        if ($user === null || ! $user->password_change_required || Accounts::isSupport($user) || $request->is(...self::ALLOWED)) {
            return $next($request);
        }

        return redirect()->route('ganti-kata-sandi');
    }
}
