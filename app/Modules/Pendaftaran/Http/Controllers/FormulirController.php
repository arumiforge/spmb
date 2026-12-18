<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Http\Controllers;

use App\Http\Frontend\Locales;
use App\Modules\Pendaftaran\Availability\AvailabilityResult;
use App\Modules\Pendaftaran\Availability\RegistrationAvailability;
use App\Modules\Pendaftaran\Drafts\DraftSession;
use App\Modules\Pendaftaran\Form\ApplicantForm;
use App\Modules\Pendaftaran\Form\ClassChoice;
use App\Modules\Pendaftaran\Http\DraftPayload;
use App\Modules\Pendaftaran\Models\RegistrationDraft;
use App\Platform\Security\Turnstile\TurnstileRequirement;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The public registration form (`/daftar`, `/en/daftar`, `/ar/daftar`; server-side rendered; D-240, D-241). The page
 * shows the class choice first; once a draft is started (drafts API) it gets the form built for that draft and the
 * session owner's answers. Nothing is written here.
 *
 * `availability` says whether a new form may be started now (D-243): when closed, the friendly reason and the next
 * opening. `turnstile` says whether the send step shows the Turnstile widget (D-240) and with which site key.
 */
final class FormulirController
{
    public function __invoke(
        ClassChoice $choice,
        DraftSession $session,
        DraftPayload $payload,
        RegistrationAvailability $availability,
        TurnstileRequirement $turnstile,
    ): Response {
        $locale = Locales::current();
        $draft = $session->current();
        $state = null;
        $form = null;

        if ($draft instanceof RegistrationDraft) {
            $built = ApplicantForm::forDraft($draft);
            $state = $payload->state($draft, $built);
            $form = $payload->form($built, $draft, $locale);
        }

        return Inertia::render('Pendaftaran/Formulir', [
            'title' => trans('Pendaftaran.formTitle'),
            'classChoice' => $choice->toProps($locale),
            'availability' => self::availability($availability->check()),
            'turnstile' => ['required' => $turnstile->required(), 'site_key' => $turnstile->siteKey()],
            'form' => $form,
            'draft' => $state,
            'draftExpired' => ! $draft instanceof RegistrationDraft && $session->expired(),
            'sessionMinutes' => $session->minutes(),
        ]);
    }

    /**
     * @return array{open: bool, reason: string|null, message: string|null, next_opening: string|null}
     */
    public static function availability(AvailabilityResult $result): array
    {
        return [
            'open' => $result->open,
            'reason' => $result->reason?->value,
            'message' => $result->message,
            'next_opening' => $result->nextOpeningMessage(),
        ];
    }
}
