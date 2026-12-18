<?php

declare(strict_types=1);

namespace App\Auth\Http\Controllers;

use App\Auth\Accounts;
use App\Auth\AuthContext;
use App\Auth\PendingSignIn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

/** Signs out of the current host and ends the session (D-206). */
final class SignOutController
{
    public function __invoke(Request $request): RedirectResponse
    {
        $user = Accounts::current();

        if ($user !== null) {
            Accounts::signedOut($user);
        }

        PendingSignIn::clear($request);
        Auth::guard(AuthContext::guard())->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Inertia::flash('message', __('Akun.signedOut'));

        return redirect()->route('masuk');
    }
}
