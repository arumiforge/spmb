<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Http;

use App\Modules\Berkas\Models\UploadDraft;
use App\Modules\Berkas\Uploads\UploadService;
use App\Modules\Pendaftaran\Drafts\DraftSession;
use App\Modules\Pendaftaran\Form\ApplicantForm;
use App\Modules\Pendaftaran\Models\RegistrationDraft;
use App\Modules\Pengaturan\Models\DocumentType;

/**
 * The draft as the form page sees it (D-241): where the applicant is, the class choice, the answers per step and
 * when the session runs out. Only ever sent to the session that owns the draft.
 *
 * The form props add to each document of a documents section its type id (the upload route takes it) and the
 * draft's current upload of that type (UploadService::present(), with a short-lived preview link; D-244).
 */
final readonly class DraftPayload
{
    public function __construct(private DraftSession $session, private UploadService $uploads) {}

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
     * The form built for the draft in `$locale`, documents with their type id and the draft's upload.
     *
     * @return array<string, mixed>
     */
    public function form(ApplicantForm $form, RegistrationDraft $draft, ?string $locale = null): array
    {
        $props = $form->toProps($locale ?? $draft->locale, $draft);
        $steps = [];

        foreach ($props['steps'] as $step) {
            $sections = is_array($step['sections'] ?? null) ? $step['sections'] : [];
            $step['sections'] = array_map(
                fn (mixed $section): mixed => is_array($section) && is_array($section['documents'] ?? null)
                    ? [...$section, 'documents' => array_map(fn (mixed $document): mixed => $this->document($document, $draft), $section['documents'])]
                    : $section,
                $sections,
            );
            $steps[] = $step;
        }

        $props['steps'] = $steps;

        return $props;
    }

    private function document(mixed $document, RegistrationDraft $draft): mixed
    {
        if (! is_array($document) || ! is_string($document['code'] ?? null)) {
            return $document;
        }

        $id = DocumentType::query()->where('code', $document['code'])->value('id');
        $id = is_numeric($id) ? (int) $id : null;
        $upload = $id === null ? null : UploadDraft::query()
            ->where('registration_draft_id', $draft->id)
            ->where('document_type_id', $id)
            ->first();

        return [
            ...$document,
            'id' => $id,
            'file' => $upload instanceof UploadDraft ? $this->uploads->present($upload) : null,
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

        return ['draft' => $this->state($draft, $form), 'form' => $this->form($form, $draft)];
    }
}
