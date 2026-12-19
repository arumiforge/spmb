<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Http\Controllers;

use App\Http\Frontend\Locales;
use App\Modules\Pendaftaran\Availability\AvailabilityResult;
use App\Modules\Pendaftaran\Availability\RegistrationAvailability;
use App\Modules\Pendaftaran\Drafts\DraftSession;
use App\Modules\Pendaftaran\Enums\RegistrationMethod;
use App\Modules\Pendaftaran\Form\ApplicantForm;
use App\Modules\Pendaftaran\Form\ClassChoice;
use App\Modules\Pendaftaran\Http\DraftPayload;
use App\Modules\Pendaftaran\Models\RegistrationDraft;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Drafts API of the public form (JSON; D-241). The draft belongs to the server session (DraftSession): start one
 * after the class choice, read it, save a step (autosave keeps what is valid; a normal save checks the whole step
 * and moves on) and delete it. 404 when the session has no draft, 409 when its draft ran out of time.
 *
 * DraftSession is injected per action, never in the constructor: the controller is built before the `school`
 * middleware switches the session store to the school's.
 */
final class DraftController
{
    public const string FIELD_CLASS = 'class_type_id';

    /**
     * `POST daftar/draf`: start a draft for a class (and method) in the open wave. Refused (422, with the reason
     * and the next opening) while RegistrationAvailability says the form is closed (D-243), and on the class field
     * when the class is full (ClassQuota, D-255; submit checks again with the row locked).
     */
    public function store(
        Request $request,
        ClassChoice $choice,
        DraftSession $session,
        DraftPayload $payload,
        RegistrationAvailability $availability,
    ): JsonResponse {
        $locale = $this->locale($request->input('locale'));
        $asks = $choice->asksMethod();
        $classIds = array_map(static fn (ClassType $class): int => $class->id, $choice->classes());

        $validator = Validator::make($request->all(), [
            'class_type_id' => ['required', 'integer', Rule::in($classIds)],
            'method' => $asks ? ['required', Rule::enum(RegistrationMethod::class)] : ['nullable'],
        ], [
            'class_type_id.*' => trans('Pendaftaran.drafts.class', [], $locale),
            'method.*' => trans('Pendaftaran.drafts.method', [], $locale),
        ]);

        if ($validator->fails()) {
            return $this->invalid(trans('Pendaftaran.drafts.check', [], $locale), $validator->errors()->toArray());
        }

        [$result, $closed] = $this->availability($availability, $locale);
        $year = $result->academicYear;
        $wave = $result->wave;

        if (! $result->open || ! $year instanceof AcademicYear || ! $wave instanceof RegistrationWave) {
            $message = $closed['message'] ?? trans('Pendaftaran.drafts.closed', [], $locale);

            return new JsonResponse([
                'message' => $message,
                'errors' => ['class_type_id' => [$message]],
                'availability' => $closed,
            ], 422);
        }

        $classId = $request->integer('class_type_id');

        if (in_array($classId, $choice->fullClassIds(), true)) {
            $message = trans('Pendaftaran.drafts.classFull', [], $locale);

            return $this->invalid($message, ['class_type_id' => [$message]]);
        }

        $method = $asks ? RegistrationMethod::from($request->string('method')->toString()) : RegistrationMethod::Mandiri;
        $form = ApplicantForm::current();
        $data = [];
        $classStep = $this->stepOf($form, self::FIELD_CLASS);

        if ($classStep !== null) {
            $data[$classStep] = [self::FIELD_CLASS => $classId];
        }

        $draft = $session->start([
            'academic_year_id' => $year->id,
            'wave_id' => $wave->id,
            'class_type_id' => $classId,
            'form_definition_id' => $form->version?->id,
            'method' => $method,
            'locale' => $locale,
            'current_step' => $form->stepKeys()[0] ?? null,
            'data' => $data,
        ]);

        return new JsonResponse($payload->withForm($draft), 201);
    }

    /** `GET daftar/draf`: the session's draft and its form. */
    public function show(DraftSession $session, DraftPayload $payload): JsonResponse
    {
        $draft = $session->current();

        if (! $draft instanceof RegistrationDraft) {
            return $this->missing($session);
        }

        return new JsonResponse($payload->withForm($draft));
    }

    /** `PUT daftar/draf/langkah/{step}`: save the answers of one step. */
    public function update(Request $request, string $step, DraftSession $session, DraftPayload $payload): JsonResponse
    {
        $draft = $session->current();

        if (! $draft instanceof RegistrationDraft) {
            return $this->missing($session);
        }

        $form = ApplicantForm::forDraft($draft);

        if (! $form->hasStep($step)) {
            return new JsonResponse(['message' => trans('Pendaftaran.drafts.step', [], $draft->locale)], 404);
        }

        $answers = $request->input('answers', []);
        $autosave = $request->boolean('autosave');
        $result = $form->check($step, $draft, is_array($answers) ? $answers : [], $autosave);

        if (! $autosave && $result['errors'] !== []) {
            return $this->invalid(trans('Pendaftaran.drafts.check', [], $draft->locale), $result['errors']);
        }

        $data = $draft->data ?? [];
        $stored = is_array($data[$step] ?? null) ? $data[$step] : [];
        $data[$step] = $autosave ? [...$stored, ...$result['values']] : $result['values'];
        $draft->data = $data;

        $class = $result['values'][self::FIELD_CLASS] ?? null;

        if (is_int($class)) {
            $draft->class_type_id = $class;
        }

        if (! $autosave) {
            $draft->current_step = $this->furthest($form, $draft->current_step, $form->nextStep($step) ?? $step);
        }

        $draft->save();
        $session->touch($draft);

        return new JsonResponse([
            'message' => trans('Pendaftaran.drafts.saved', [], $draft->locale),
            'errors' => $result['errors'],
            ...$payload->withForm($draft),
        ]);
    }

    /** `DELETE daftar/draf`: delete the session's draft and its uploaded files (start over). */
    public function destroy(Request $request, DraftSession $session): JsonResponse
    {
        $locale = $session->current()->locale ?? $this->locale($request->input('locale'));

        if (! $session->discard()) {
            return new JsonResponse(['message' => trans('Pendaftaran.drafts.none', [], $locale)], 404);
        }

        return new JsonResponse(['message' => trans('Pendaftaran.drafts.deleted', [], $locale)]);
    }

    /**
     * RegistrationAvailability::check() and its page props, the messages in `$locale`.
     *
     * @return array{0: AvailabilityResult, 1: array{open: bool, reason: string|null, message: string|null, next_opening: string|null}}
     */
    private function availability(RegistrationAvailability $availability, string $locale): array
    {
        $previous = App::getLocale();
        App::setLocale($locale);

        try {
            $result = $availability->check();

            return [$result, FormulirController::availability($result)];
        } finally {
            App::setLocale($previous);
        }
    }

    private function missing(DraftSession $session): JsonResponse
    {
        if ($session->expired()) {
            return new JsonResponse(['message' => trans('Pendaftaran.drafts.expired')], 409);
        }

        return new JsonResponse(['message' => trans('Pendaftaran.drafts.none')], 404);
    }

    /**
     * @param  array<array-key, mixed>  $errors
     */
    private function invalid(string $message, array $errors): JsonResponse
    {
        return new JsonResponse(['message' => $message, 'errors' => $errors], 422);
    }

    private function locale(mixed $locale): string
    {
        return is_string($locale) && Locales::isKnown($locale) ? $locale : Locales::DEFAULT;
    }

    private function stepOf(ApplicantForm $form, string $fieldKey): ?string
    {
        foreach ($form->stepKeys() as $stepKey) {
            foreach ($form->publicFields($stepKey) as $field) {
                if ($field->key === $fieldKey) {
                    return $stepKey;
                }
            }
        }

        return null;
    }

    private function furthest(ApplicantForm $form, ?string $current, string $candidate): string
    {
        $steps = $form->stepKeys();
        $at = $current === null ? false : array_search($current, $steps, true);
        $next = array_search($candidate, $steps, true);

        return $at !== false && $next !== false && $at > $next ? (string) $current : $candidate;
    }
}
