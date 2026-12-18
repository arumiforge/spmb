<?php

declare(strict_types=1);

namespace App\Central\Support\Http;

use App\Auth\AuthContext;
use App\Central\Support\SupportHandover;
use App\Central\Support\SupportSessionMarker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/**
 * School side of the hand-over (D-209, `/dukungan/masuk/{token}`, signed): consumes the one-time token, signs in the
 * hidden support user of that Platform Admin with the grant's role, marks the session and opens the dashboard.
 */
final readonly class HandoverController
{
    public const string AFTER_SIGN_IN = '/dasbor';

    public function __construct(private SupportHandover $handover) {}

    public function __invoke(Request $request, string $token): RedirectResponse
    {
        $session = $this->handover->consume($token, $request);

        if ($session === null) {
            Inertia::flash('error', __('Dukungan.handover.invalid'));

            return redirect()->to(Route::has('login') ? route('login') : '/');
        }

        $user = $this->handover->supportUser($session);
        $guard = Auth::guard(AuthContext::SCHOOL_GUARD);

        if ($guard->check()) {
            $guard->logout();
        }

        $request->session()->invalidate();
        $guard->login($user);
        $request->session()->regenerateToken();
        SupportSessionMarker::mark($request->session(), $session->id);

        return redirect()->to(self::AFTER_SIGN_IN);
    }
}
