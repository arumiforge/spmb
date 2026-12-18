<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Http;

use App\Modules\Pendaftaran\Drafts\DraftSession;
use App\Modules\Pendaftaran\Form\ApplicantForm;
use App\Modules\Pendaftaran\Models\RegistrationDraft;

/**
 * The draft as the form page sees it (D-241): where the applicant is, the class choice, the answers per step and
 * when the session runs out. Only ever sent to the session that owns the draft.
 */
final readonly class DraftPayload
{
    public function __construct(private DraftSession $session) {}

    /**
     * @return array{step: string|null, steps: list<string>, class_type_id: int|null, wave_id: int|null, method: string|null, locale: string, answers: array<string, mixed>, expires_at: string, minutes: int}
     */
    public function state(RegistrationDraft $draft, ApplicantForm $form): array
    {
        $steps = $form->stepKeys();

        return [
            'step' => $draft->current_step ?? ($steps[0] ?? null),
            'steps' => $steps,
            'class_type_id' => $draft->class_type_id,
            'wave_id' => $draft->wave_id,
            'method' => $draft->method?->value,
            'locale' => $draft->locale,
            'answers' => $draft->data ?? [],
            'expires_at' => $draft->expires_at->toIso8601String(),
            'minutes' => $this->session->minutes(),
        ];
    }

    /**
     * The draft with the form built for it (its form version, method and class).
     *
     * @return array{draft: array<string, mixed>, form: array<string, mixed>}
     */
    public function withForm(RegistrationDraft $draft): array
    {
        $form = ApplicantForm::forDraft($draft);

        return ['draft' => $this->state($draft, $form), 'form' => $form->toProps($draft->locale, $draft)];
    }
}
