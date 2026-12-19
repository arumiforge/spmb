<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Http\Controllers;

use App\Http\Frontend\Locales;
use App\Http\Frontend\PublicRoute;
use App\Modules\Pendaftaran\Applicant\Session\ApplicantSession;
use App\Modules\Pendaftaran\Drafts\DraftSession;
use App\Modules\Pendaftaran\Models\RegistrationDraft;
use App\Modules\Pendaftaran\Submit\SubmitInput;
use App\Modules\Pendaftaran\Submit\SubmitRefused;
use App\Modules\Pendaftaran\Submit\SubmitRegistration;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Validation\ValidationException;

/**
 * `POST daftar/kirim`: sends the session's draft (SubmitRegistration, D-241). JSON for the form page: 201
 * `{message, redirect}` (the finish page), 422 `{message, errors}` (keys `form`, `consent`, `turnstile`,
 * `answers.<step>.<field>`), 409 `{message}` when the session has no live draft. A plain form post redirects instead.
 * Messages are in the draft's language. A sent registration also gives this browser the applicant's access
 * (ApplicantSession, D-245).
 *
 * Everything is injected per action, never in the constructor: the controller is built before the `school`
 * middleware switches the session store to the school's.
 */
final class SubmitController
{
    public function __invoke(
        Request $request,
        DraftSession $drafts,
        Session $session,
        SubmitRegistration $submit,
        ApplicantSession $access,
    ): JsonResponse|RedirectResponse
    {
        $draft = $drafts->current();
        $locale = $draft instanceof RegistrationDraft && Locales::isKnown($draft->locale) ? $draft->locale : $this->locale($request);
        $previous = App::getLocale();
        App::setLocale($locale);

        try {
            if (! $draft instanceof RegistrationDraft) {
                return $this->missing($request, $drafts, $session, $locale);
            }

            try {
                $submitted = $submit->submit($draft, SubmitInput::fromRequest($request));
            } catch (SubmitRefused $refused) {
                if ($request->expectsJson()) {
                    return new JsonResponse(['message' => $refused->getMessage(), 'errors' => $refused->errors], 422);
                }

                throw ValidationException::withMessages($refused->errors)
                    ->redirectTo(route(PublicRoute::name('pendaftaran.formulir', $locale)));
            }

            $drafts->forget();
            // This browser may open Cek Status straight away (D-245); granting starts a new session id.
            $access->grant($submitted->registration);
            SelesaiController::remember($session, $submitted, $locale);
            $finish = route(PublicRoute::name('pendaftaran.selesai', $locale));

            if (! $request->expectsJson()) {
                return redirect()->to($finish);
            }

            return new JsonResponse(['message' => trans('PendaftaranKirim.sent'), 'redirect' => $finish], 201);
        } finally {
            App::setLocale($previous);
        }
    }

    private function missing(Request $request, DraftSession $drafts, Session $session, string $locale): JsonResponse|RedirectResponse
    {
        $message = match (true) {
            SelesaiController::hasPending($session) => trans('PendaftaranKirim.errors.sent'),
            $drafts->expired() => trans('PendaftaranKirim.errors.expired'),
            default => trans('PendaftaranKirim.errors.none'),
        };

        if ($request->expectsJson()) {
            return new JsonResponse(['message' => $message], 409);
        }

        return redirect()->to(route(PublicRoute::name('pendaftaran.formulir', $locale)))
            ->withErrors([SubmitRefused::FORM => $message]);
    }

    private function locale(Request $request): string
    {
        $locale = $request->input('locale');

        return is_string($locale) && Locales::isKnown($locale) ? $locale : Locales::DEFAULT;
    }
}
