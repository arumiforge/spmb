<?php

declare(strict_types=1);

namespace App\Central\Support\Http;

use App\Auth\AuthContext;
use App\Central\Support\Models\SupportSession;
use App\Central\Support\SupportHandover;
use App\Central\Support\SupportSessionMarker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

/**
 * School side of the hand-over (D-209, `/dukungan/masuk/{token}`, signed): consumes the one-time token, signs in the
 * hidden support user of that Platform Admin with the grant's role, marks the session and opens the dashboard.
 */
final readonly class HandoverController
{
    public function __construct(private SupportHandover $handover) {}

    public function __invoke(Request $request, string $token): RedirectResponse
    {
        $session = $this->handover->consume($token, $request);

        if (! $session instanceof SupportSession) {
            Inertia::flash('error', __('Dukungan.handover.invalid'));

            return redirect()->to(SupportRedirects::signedOut());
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

        return redirect()->to(SupportRedirects::afterSignIn());
    }
}
