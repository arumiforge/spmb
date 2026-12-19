<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Applicant\Http\Controllers;

use App\Http\Frontend\Locales;
use App\Http\Frontend\PublicRoute;
use App\Modules\Pendaftaran\Access\AccessLink;
use App\Modules\Pendaftaran\Access\ApplicantAccessToken;
use App\Modules\Pendaftaran\Applicant\Access\ApplicantLookup;
use App\Modules\Pendaftaran\Applicant\Access\ApplicantPages;
use App\Modules\Pendaftaran\Applicant\Http\Middleware\EnsureApplicantSession;
use App\Modules\Pendaftaran\Applicant\Session\ApplicantSession;
use App\Modules\Pendaftaran\Models\Registration;
use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Audit\Contracts\AuditActorResolver;
use App\Platform\Security\Turnstile\TurnstileRequirement;
use App\Platform\Security\Turnstile\TurnstileVerifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * The applicant's way in without an account (D-008, D-245): Cek Status (`/cek-status`, three languages) with the
 * registration number and date of birth, the private link (`/tautan/{token}`), "Keluar" and a new private link.
 * Every failed try gets the same message, so nobody learns whether a number exists; the limits are the named rate
 * limiters of ApplicantLimits. Access lives in ApplicantSession only; the token, NIK and NISN never go into a URL
 * the applicant is sent to.
 *
 * Everything is injected per action, never in the constructor: the `school` middleware replaces the session store.
 */
final class CekStatusController
{
    /** `GET cek-status`: the form, or the status page when this browser already has access. */
    public function show(Request $request, ApplicantSession $access, TurnstileRequirement $turnstile): Response
    {
        $locale = Locales::current();

        if ($access->current() instanceof Registration) {
            return ApplicantPages::private(redirect()->to(ApplicantPages::dataUrl($locale)));
        }

        $expired = $request->session()->get(ApplicantPages::EXPIRED_FLASH) === true;

        if ($access->expired()) {
            $access->end();
            $expired = true;
        }

        $old = $request->old('number');
        $register = PublicRoute::name('pendaftaran.formulir', $locale);

        $response = Inertia::render('Pendaftaran/CekStatus/Masuk', [
            'title' => trans('PendaftaranStatus.title'),
            'turnstile' => ['required' => $turnstile->required(), 'site_key' => $turnstile->siteKey()],
            'expired' => $expired,
            'signedOut' => $request->session()->get(ApplicantPages::SIGNED_OUT_FLASH) === true,
            'old' => ['number' => is_string($old) ? $old : ''],
            'links' => [
                'submit' => route('cek-status.masuk'),
                'register' => Route::has($register) ? route($register) : null,
            ],
        ])->toResponse($request);

        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }

    /** `POST cek-status/masuk`: number + date of birth (and Turnstile when it is on). */
    public function signIn(
        Request $request,
        ApplicantSession $access,
        ApplicantLookup $lookup,
        TurnstileRequirement $turnstile,
        TurnstileVerifier $verifier,
    ): RedirectResponse {
        $locale = ApplicantPages::locale($request);

        if ($turnstile->required() && ! $verifier->verify($this->turnstileToken($request), $request->ip())) {
            return $this->refuse($request, $locale, 'turnstile');
        }

        $registration = $lookup->find($request->input('number'), $request->input('birth_date'));

        if (! $registration instanceof Registration) {
            return $this->refuse($request, $locale, 'failed');
        }

        $access->grant($registration);

        return ApplicantPages::private(redirect()->to(ApplicantPages::dataUrl($locale)));
    }

    /** `GET tautan/{token}`: the private link from the finish page (string id: a public route, no binding). */
    public function link(string $token, ApplicantSession $access, ApplicantAccessToken $tokens): RedirectResponse
    {
        $locale = Locales::current();
        $registration = $tokens->find($token);

        if (! $registration instanceof Registration) {
            return ApplicantPages::private(redirect()->to(ApplicantPages::statusUrl($locale))
                ->withErrors(['form' => trans('PendaftaranStatus.errors.failed')]));
        }

        $access->grant($registration);

        return ApplicantPages::private(redirect()->to(ApplicantPages::dataUrl($locale)));
    }

    /** `POST cek-status/keluar`: ends the access in this browser. */
    public function signOut(Request $request, ApplicantSession $access): RedirectResponse
    {
        $locale = ApplicantPages::locale($request);
        $access->end();
        $request->session()->flash(ApplicantPages::SIGNED_OUT_FLASH, true);

        return ApplicantPages::private(redirect()->to(ApplicantPages::statusUrl($locale)));
    }

    /**
     * `POST cek-status/tautan-baru` (behind EnsureApplicantSession): a new private link; the old one stops working.
     * The new link is shown once on the status page (session flash `applicant_new_link`).
     */
    public function newLink(Request $request, ApplicantAccessToken $tokens, AuditActorResolver $actors): RedirectResponse
    {
        $locale = ApplicantPages::locale($request);
        $registration = EnsureApplicantSession::registration($request);
        $token = $actors->actingAs(AuditActor::guest(), static fn (): string => $tokens->issue($registration));

        $request->session()->flash(ApplicantPages::NEW_LINK_FLASH, AccessLink::forToken($token, $locale));

        return ApplicantPages::private(redirect()->to(ApplicantPages::dataUrl($locale)));
    }

    private function refuse(Request $request, string $locale, string $reason): RedirectResponse
    {
        return ApplicantPages::private(redirect()->to(ApplicantPages::statusUrl($locale))
            ->withErrors(['form' => trans('PendaftaranStatus.errors.'.$reason, [], $locale)])
            ->withInput($request->only('number')));
    }

    private function turnstileToken(Request $request): string
    {
        $token = $request->input('turnstile', $request->input('cf-turnstile-response'));

        return is_string($token) ? trim($token) : '';
    }
}
