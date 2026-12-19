<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Changes;

use App\Modules\Pendaftaran\Enums\ContactPhoneOwner;
use App\Modules\Pendaftaran\Enums\OriginSchoolType;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Form\AnswerNormaliser;
use App\Modules\Pendaftaran\Form\FieldRules;
use App\Modules\Pendaftaran\Form\FormField;
use App\Modules\Pendaftaran\Models\Guardian;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Enums\FieldType;
use App\Modules\Referensi\Enums\SchoolLevel;
use App\Modules\Referensi\Models\ReferenceSchool;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Changes the answers of a registration (staff, `pendaftar.edit`, D-251): the student, parents and guardian,
 * contact, origin school and the school's own fields; each changed field is checked with the same rules as the public
 * form (FieldRules on the registration's form version), staff-only fields included. Every save needs a reason; each changed area gets one
 * history row naming the changed fields (never their values) and every row change is audited. When the NIK, NISN,
 * name or birth date change, the possible-duplicate flags are worked out again. The registration number never
 * changes (D-117).
 */
final readonly class UpdateRegistration
{
    public function __construct(
        private RegistrationHistoryWriter $history,
        private DuplicateRefresher $duplicates,
    ) {}

    /**
     * @param  array<array-key, mixed>  $input  answers as the page sends them (field keys and companions)
     * @return list<string> the areas that changed (empty when nothing did)
     *
     * @throws ValidationException errors under `answers.<key>`
     */
    public function handle(Registration $registration, array $input, string $reason, ?int $by): array
    {
        if ($registration->status === RegistrationStatus::Cancelled) {
            throw ValidationException::withMessages(['form' => __('PendaftaranStafDetail.errors.cancelled')]);
        }

        $form = StaffForm::for($registration);
        $fields = $form->fields();
        $current = StaffForm::answers($registration);
        $given = AnswerNormaliser::normalise($fields, $input);
        $touched = array_keys(array_filter($given, static fn (mixed $value, string $key): bool => ! StaffForm::same($value, $current[$key] ?? null), ARRAY_FILTER_USE_BOTH));

        // Only the fields that change (and those shown by a changed yes/no answer) are checked, so an older
        // registration with a gap elsewhere can still be fixed.
        $checked = array_values(array_filter(
            $fields,
            static fn (FormField $field): bool => array_intersect([$field->key, ...$field->companions()], $touched) !== []
                || in_array($field->visibleIf['field'] ?? null, $touched, true),
        ));
        $values = $checked === [] ? [] : $this->validated($checked, [...$current, ...$given]);

        $changed = [];

        foreach ($values as $key => $value) {
            if (! StaffForm::same($value, $current[$key] ?? null)) {
                $changed[$key] = $value;
            }
        }

        if ($changed === []) {
            return [];
        }

        $identity = array_intersect_key($changed, array_flip(['nik', 'nisn', 'full_name', 'birth_date'])) !== [];
        $before = $identity ? $this->duplicates->check($registration)->registrationIds : [];

        return DB::connection('tenant')->transaction(function () use ($registration, $form, $changed, $reason, $by, $identity, $before): array {
            $this->apply($registration, $changed);

            $areas = [];

            foreach (StaffForm::AREAS as $area) {
                $keys = array_keys(array_filter($changed, static fn (mixed $value, string $key): bool => StaffForm::area($key) === $area, ARRAY_FILTER_USE_BOTH));

                if ($keys === []) {
                    continue;
                }

                $this->history->write($registration, $area, null, $this->labels($form, $keys), $reason, $by);
                $areas[] = $area;
            }

            if ($identity) {
                $this->duplicates->refresh($registration->refresh(), $before);
            }

            return $areas;
        });
    }

    /**
     * @param  list<FormField>  $fields
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function validated(array $fields, array $data): array
    {
        $rules = [];
        $attributes = [];
        $messages = [];

        foreach ($fields as $field) {
            $rules = [...$rules, ...FieldRules::for($field, false)];
            $label = FormField::text($field->label, 'id') ?? $field->key;
            $attributes[$field->key] = $label;

            foreach ($field->companions() as $companion) {
                $attributes[$companion] = $label;
            }

            if ($field->type === FieldType::Phone) {
                $messages[$field->key.'.regex'] = trans('Pendaftaran.validation.phone', ['attribute' => $label]);
            }
        }

        $generic = trans('Pendaftaran.validation.rules');
        $validator = Validator::make($data, $rules, [...(is_array($generic) ? $generic : []), ...$messages], $attributes);

        if ($validator->fails()) {
            $errors = [];

            foreach ($validator->errors()->toArray() as $key => $list) {
                $errors['answers.'.$key] = $list;
            }

            throw ValidationException::withMessages($errors);
        }

        /** @var array<string, mixed> $validated */
        $validated = $validator->validated();

        return array_intersect_key($validated, $rules);
    }

    /**
     * @param  array<string, mixed>  $changed
     */
    private function apply(Registration $registration, array $changed): void
    {
        $student = $registration->student;
        $student->fill(array_intersect_key($changed, array_flip(StaffForm::STUDENT_FIELDS)));
        $student->save();

        foreach ($changed as $key => $value) {
            if (in_array($key, StaffForm::CONTACT_FIELDS, true)) {
                $registration->setAttribute($key, match ($key) {
                    'contact_phone_owner' => ContactPhoneOwner::tryFrom($this->text($value) ?? '') ?? ContactPhoneOwner::Other,
                    'contact_phone' => $this->text($value) ?? $registration->contact_phone,
                    default => $this->text($value),
                });
            }
        }

        if (array_key_exists('has_guardian', $changed)) {
            $registration->has_guardian = $changed['has_guardian'] === true;
        }

        if (array_intersect_key($changed, array_flip(StaffForm::ORIGIN_FIELDS)) !== []) {
            $this->originSchool($registration, $changed);
        }

        $custom = array_filter($changed, static fn (string $key): bool => StaffForm::area($key) === StaffForm::AREA_CUSTOM, ARRAY_FILTER_USE_KEY);

        if ($custom !== []) {
            $registration->custom_fields = [...$registration->custom_fields, ...$custom];
        }

        $registration->save();
        $this->guardians($registration, $changed);
    }

    /**
     * A school from the list copies its name, NPSN and kind (as on the public form); a typed one clears the link.
     *
     * @param  array<string, mixed>  $changed
     */
    private function originSchool(Registration $registration, array $changed): void
    {
        if (array_key_exists('graduation_year', $changed)) {
            $registration->graduation_year = is_numeric($changed['graduation_year']) ? (int) $changed['graduation_year'] : null;
        }

        $keys = ['origin_school_name', 'origin_school_reference_id', 'origin_school_npsn', 'origin_school_type'];

        if (array_intersect_key($changed, array_flip($keys)) === []) {
            return;
        }

        $answers = [...StaffForm::answers($registration), ...$changed];
        $referenceId = $answers['origin_school_reference_id'] ?? null;
        $reference = is_numeric($referenceId) ? ReferenceSchool::query()->find((int) $referenceId) : null;

        if ($reference instanceof ReferenceSchool) {
            $registration->origin_school_reference_id = $reference->id;
            $registration->origin_school_name = $reference->name;
            $registration->origin_school_npsn = $reference->npsn;
            $registration->origin_school_type = match ($reference->level) {
                SchoolLevel::Sd => OriginSchoolType::Sd,
                SchoolLevel::Mi => OriginSchoolType::Mi,
                default => OriginSchoolType::Other,
            };

            return;
        }

        $registration->origin_school_reference_id = null;
        $registration->origin_school_name = $this->text($answers['origin_school_name'] ?? null);
        $registration->origin_school_npsn = $this->text($answers['origin_school_npsn'] ?? null);
        $registration->origin_school_type = OriginSchoolType::tryFrom($this->text($answers['origin_school_type'] ?? null) ?? '');
    }

    /**
     * Writes the father, mother and guardian rows; a missing row is created when it gets a value.
     *
     * @param  array<string, mixed>  $changed
     */
    private function guardians(Registration $registration, array $changed): void
    {
        $rows = [];

        foreach ($changed as $key => $value) {
            $target = StaffForm::guardianColumn($key);

            if ($target !== null) {
                $rows[$target[0]->value][$target[1]] = $this->text($value);
            }
        }

        foreach ($rows as $relation => $columns) {
            $guardian = Guardian::query()->where('student_id', $registration->student_id)->where('relation', $relation)->first()
                ?? new Guardian(['student_id' => $registration->student_id, 'relation' => $relation]);

            $guardian->fill($columns);
            $guardian->save();
        }
    }

    /**
     * @param  list<string>  $keys
     */
    private function labels(StaffForm $form, array $keys): string
    {
        $labels = [];

        foreach ($keys as $key) {
            $field = $form->field($key);
            $labels[] = $field instanceof FormField ? (FormField::text($field->label, 'id') ?? $key) : $key;
        }

        return implode(', ', array_values(array_unique($labels)));
    }

    private function text(mixed $value): ?string
    {
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
