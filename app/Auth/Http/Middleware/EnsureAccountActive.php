<?php

declare(strict_types=1);

namespace App\Auth\Http\Middleware;

use App\Auth\Accounts;
use App\Auth\AuthContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out an account that was deactivated while it was signed in (D-206): the next request ends the session
 * and shows the sign-in page with a friendly note.
 */
final class EnsureAccountActive
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Accounts::current();

        if ($user === null || $user->isActive()) {
            return $next($request);
        }

        Accounts::signedOut($user, 'dinonaktifkan');
        Auth::guard(AuthContext::guard())->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Inertia::flash('error', __('Akun.loginDeactivated'));

        return redirect()->route('masuk');
    }
}
