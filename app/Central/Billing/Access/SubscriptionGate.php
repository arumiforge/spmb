<?php

declare(strict_types=1);

namespace App\Central\Billing\Access;

use App\Auth\AuthContext;
use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Models\School;
use App\Central\Support\SupportSessionMarker;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pushed to the `web` group (D-232): on a school host, what the school's subscription allows. Central hosts (no
 * current school) are never touched.
 *
 * - trial, active, no subscription: nothing changes; grace: the banner for signed-in staff (`subscriptionBanner` prop).
 * - read_only: safe methods pass; a POST/PUT/PATCH/DELETE is refused (staff: back with an error message, public:
 *   a plain 403 page) unless its route name is in READ_ONLY_ALLOWED.
 * - suspended: the "berhenti sementara" page (503, no school data) unless the route name is in SUSPENDED_ALLOWED;
 *   a valid support session is treated as read_only.
 * - archived: the neutral 404 of an unknown host.
 */
final readonly class SubscriptionGate
{
    /** Route names that still accept changes while the school is read_only. */
    public const array READ_ONLY_ALLOWED = [
        // staff sign-in and sign-out, with the second step and passkeys
        'masuk', 'masuk.*', 'keluar',
        // forced set-up after sign-in, password confirmation and reset
        'atur-verifikasi', 'atur-verifikasi.*', 'ganti-kata-sandi', 'ganti-kata-sandi.*',
        'konfirmasi-kata-sandi', 'konfirmasi-kata-sandi.*', 'lupa-kata-sandi', 'lupa-kata-sandi.*',
        'atur-ulang-kata-sandi', 'atur-ulang-kata-sandi.*',
        // own account security
        'profil.kata-sandi.*', 'profil.passkey.*', 'profil.verifikasi.*',
        // support access (D-209)
        'dukungan.*',
        // the school's subscription page: the school can still pay
        'langganan', 'langganan.*',
        // the applicant status check (public, reads only) and browser error reports
        'cek-status', 'cek-status.*', '*.cek-status', '*.cek-status.*', 'errors.store',
    ];

    /** Route names still open while the school is suspended (staff sign-in, support access, paying). */
    public const array SUSPENDED_ALLOWED = [
        'masuk', 'masuk.*', 'keluar',
        'atur-verifikasi', 'atur-verifikasi.*', 'ganti-kata-sandi', 'ganti-kata-sandi.*',
        'dukungan.*',
        'langganan', 'langganan.*',
        'errors.store',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! School::current() instanceof School) {
            /** @var Response */
            return $next($request);
        }

        return match (SchoolAccess::state()) {
            SubscriptionStatus::Archived => response()->view('errors.school-not-found', [], Response::HTTP_NOT_FOUND),
            SubscriptionStatus::Suspended => $this->suspended($request, $next),
            SubscriptionStatus::ReadOnly => $this->readOnly($request, $next),
            SubscriptionStatus::Grace => $this->pass($request, $next),
            default => $this->next($request, $next),
        };
    }

    private function suspended(Request $request, Closure $next): Response
    {
        if ($this->routeIs($request, self::SUSPENDED_ALLOWED)) {
            return $this->pass($request, $next);
        }

        if ($this->inSupportSession()) {
            return $this->readOnly($request, $next);
        }

        if ($request->header('X-Inertia') !== null) {
            // A full page load shows the stopped page instead of an HTML modal.
            return Inertia::location($request->isMethodSafe() ? $request->fullUrl() : url()->previous());
        }

        $user = $this->staff();

        return response()->view('errors.school-stopped', [
            'title' => __('BillingSekolah.stopped.title'),
            'message' => __('BillingSekolah.stopped.message'),
            'payUrl' => SubscriptionBanner::payUrl($user),
            'signedIn' => $user instanceof User,
        ], Response::HTTP_SERVICE_UNAVAILABLE);
    }

    private function readOnly(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe() || $this->routeIs($request, self::READ_ONLY_ALLOWED)) {
            return $this->pass($request, $next);
        }

        $message = (string) __('BillingSekolah.readOnly.refused');

        if ($request->expectsJson() && $request->header('X-Inertia') === null) {
            return response()->json(['message' => $message], Response::HTTP_FORBIDDEN);
        }

        if ($this->staff() instanceof User) {
            Inertia::flash('error', $message);

            return back();
        }

        return response()->view('errors.school-stopped', [
            'title' => __('BillingSekolah.readOnly.publicTitle'),
            'message' => __('BillingSekolah.readOnly.publicMessage'),
            'payUrl' => null,
            'signedIn' => false,
        ], Response::HTTP_FORBIDDEN);
    }

    /**
     * Lets the request through with the banner data for signed-in staff.
     */
    private function pass(Request $request, Closure $next): Response
    {
        if ($request->hasSession()) {
            Inertia::share('subscriptionBanner', fn (): ?array => SubscriptionBanner::data(SchoolAccess::subscription(), $this->staff()));
        }

        return $this->next($request, $next);
    }

    private function next(Request $request, Closure $next): Response
    {
        /** @var Response */
        return $next($request);
    }

    /**
     * @param  list<string>  $patterns
     */
    private function routeIs(Request $request, array $patterns): bool
    {
        $name = $request->route()?->getName();

        return is_string($name) && Str::is($patterns, $name);
    }

    private function staff(): ?User
    {
        $user = Auth::guard(AuthContext::SCHOOL_GUARD)->user();

        return $user instanceof User ? $user : null;
    }

    /**
     * A support user with a support-session marker; EnsureSupportSession (earlier in `web`) has already signed out any
     * that is no longer valid.
     */
    private function inSupportSession(): bool
    {
        return $this->staff()?->isSupportUser() === true && SupportSessionMarker::current() !== null;
    }
}
