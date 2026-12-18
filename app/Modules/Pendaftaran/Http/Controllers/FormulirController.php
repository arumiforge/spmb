<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Http\Controllers;

use App\Http\Frontend\Locales;
use App\Modules\Pendaftaran\Drafts\DraftSession;
use App\Modules\Pendaftaran\Form\ApplicantForm;
use App\Modules\Pendaftaran\Form\ClassChoice;
use App\Modules\Pendaftaran\Http\DraftPayload;
use App\Modules\Pendaftaran\Models\RegistrationDraft;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The public registration form (`/daftar`, `/en/daftar`, `/ar/daftar`; server-side rendered; D-240, D-241). The page
 * shows the class choice first; once a draft is started (drafts API) it gets the form built for that draft and the
 * session owner's answers. Nothing is written here.
 */
final class FormulirController
{
    public function __invoke(ClassChoice $choice, DraftSession $session, DraftPayload $payload): Response
    {
        $locale = Locales::current();
        $draft = $session->current();
        $state = null;
        $form = null;

        if ($draft instanceof RegistrationDraft) {
            $built = ApplicantForm::forDraft($draft);
            $state = $payload->state($draft, $built);
            $form = $built->toProps($locale, $draft);
        }

        return Inertia::render('Pendaftaran/Formulir', [
            'title' => trans('Pendaftaran.formTitle'),
            'classChoice' => $choice->toProps($locale),
            'form' => $form,
            'draft' => $state,
            'draftExpired' => ! $draft instanceof RegistrationDraft && $session->expired(),
            'sessionMinutes' => $session->minutes(),
        ]);
    }
}
