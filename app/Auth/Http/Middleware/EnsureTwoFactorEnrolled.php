<?php

declare(strict_types=1);

namespace App\Auth\Http\Middleware;

use App\Auth\Accounts;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every Platform Admin, and school staff whose role is listed in `security.two_factor_required_roles`, must turn
 * on two-step verification before anything else (D-207). Support users enter through a support grant instead.
 */
final class EnsureTwoFactorEnrolled
{
    /** Paths the account may still open. */
    public const array ALLOWED = ['atur-verifikasi', 'atur-verifikasi/*', 'ganti-kata-sandi', 'keluar'];

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Accounts::current();

        if ($user === null
            || $request->is(...self::ALLOWED)
            || Accounts::hasTwoFactor($user)
            || ! Accounts::requiresTwoFactor($user)) {
            return $next($request);
        }

        return redirect()->route('atur-verifikasi');
    }
}
