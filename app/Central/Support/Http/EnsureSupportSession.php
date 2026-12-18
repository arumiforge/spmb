<?php

declare(strict_types=1);

namespace App\Central\Support\Http;

use App\Auth\AuthContext;
use App\Central\Models\School;
use App\Central\Support\Models\SupportSession;
use App\Central\Support\SupportAccess;
use App\Central\Support\SupportBanner;
use App\Central\Support\SupportSessionEndReason;
use App\Central\Support\SupportSessionMarker;
use App\Models\User;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pushed to the `web` group (D-209): on a school host, every request of a support session re-checks that the session
 * belongs to this school and is open, that its grant is still active and that the signed-in user is that Platform
 * Admin's support user. Otherwise it closes the session with the right reason, signs out and redirects with a
 * friendly message. A support user without a valid marker is signed out as well. `last_seen_at` is updated at most
 * once a minute; the "Mode bantuan" banner data is shared with the page (`support`).
 */
final readonly class EnsureSupportSession
{
    /** Seconds between two `last_seen_at` updates. */
    public const int TOUCH_EVERY = 60;

    public function __construct(private SupportAccess $access) {}

    public function handle(Request $request, Closure $next): Response
    {
        $school = School::current();

        if (! $school instanceof School || ! $request->hasSession()) {
            /** @var Response */
            return $next($request);
        }

        $id = SupportSessionMarker::current();
        $user = Auth::guard(AuthContext::SCHOOL_GUARD)->user();
        $supportUser = $user instanceof User && $user->isSupportUser() ? $user : null;

        if ($id === null) {
            return $supportUser instanceof User ? $this->signOut($request) : $this->pass($request, $next);
        }

        $session = SupportSession::query()->with('grant')->find($id);

        if (! $session instanceof SupportSession || $session->school_id !== $school->id) {
            SupportSessionMarker::forget($request->session());

            return $supportUser instanceof User ? $this->signOut($request) : $this->pass($request, $next);
        }

        if (! $supportUser instanceof User || $supportUser->support_platform_user_id !== $session->platform_user_id) {
            // Someone else signed in on this browser after the support session: it is over, they stay signed in.
            $this->access->endSession($session, SupportSessionEndReason::SignedOut);
            SupportSessionMarker::forget($request->session());

            return $supportUser instanceof User ? $this->signOut($request) : $this->pass($request, $next);
        }

        $reason = $this->endReason($session);

        if ($reason instanceof SupportSessionEndReason) {
            $this->access->endSession($session, $reason);

            return $this->signOut($request);
        }

        $this->touch($session);
        Inertia::share('support', static fn (): array => SupportBanner::data($session));

        /** @var Response */
        return $next($request);
    }

    private function pass(Request $request, Closure $next): Response
    {
        /** @var Response */
        return $next($request);
    }

    /**
     * Why the session must end now, or null while it is valid. A session that ended already ends nothing again.
     */
    private function endReason(SupportSession $session): ?SupportSessionEndReason
    {
        if (! $session->isOpen()) {
            return SupportSessionEndReason::EndedBySchool;
        }

        if (! $session->grant->isActive()) {
            return SupportSessionEndReason::GrantEnded;
        }

        $lifetime = config('session.lifetime');
        $lastSeen = $session->last_seen_at ?? $session->started_at;

        if (is_numeric($lifetime) && $lastSeen !== null && $lastSeen->lessThan(Date::now()->subMinutes((int) $lifetime))) {
            return SupportSessionEndReason::Expired;
        }

        return null;
    }

    private function touch(SupportSession $session): void
    {
        $now = Date::now();

        if ($session->last_seen_at === null || $session->last_seen_at->lessThan($now->copy()->subSeconds(self::TOUCH_EVERY))) {
            SupportSession::query()->whereKey($session->id)->update(['last_seen_at' => $now]);
        }
    }

    private function signOut(Request $request): RedirectResponse
    {
        $guard = Auth::guard(AuthContext::SCHOOL_GUARD);

        if ($guard->check()) {
            $guard->logout();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        Inertia::flash('warning', __('Dukungan.signedOut'));

        return redirect()->to(Route::has('login') ? route('login') : '/');
    }
}
