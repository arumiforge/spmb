<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Applicant\Corrections;

use App\Modules\Pendaftaran\Enums\ContactPhoneOwner;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Form\AnswerNormaliser;
use App\Modules\Pendaftaran\Form\ApplicantForm;
use App\Modules\Pendaftaran\Form\FieldRules;
use App\Modules\Pendaftaran\Form\FormField;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\RegistrationHistory;
use App\Modules\Pendaftaran\Models\Student;
use App\Modules\Pengaturan\Enums\FieldType;
use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Audit\Contracts\AuditActorResolver;
use App\Platform\Settings\Contracts\SchoolSettings;
use BackedEnum;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * What the applicant may correct on the status page (D-148, D-246): address, RT/RW, region names, postal code, phone
 * numbers, the owner of the WhatsApp number and email; nothing else. Allowed while `status_page.corrections_enabled`
 * is on and the registration is not cancelled. The fields, labels and rules are those of the registration's own form
 * version (R11), so a correction is checked like the form; a changed region name clears its code (the name was typed,
 * not picked from the list). Audited as the applicant (AuditActor::guest()) plus a registration history entry that
 * names the changed fields (never their values).
 */
final readonly class Corrections
{
    /** History area of an applicant's correction. */
    public const string HISTORY_AREA = 'correction';

    /** @var list<string> keys stored on the student */
    public const array STUDENT_KEYS = ['address', 'rt', 'rw', 'village', 'district', 'regency', 'province', 'postal_code', 'phone'];

    /** @var list<string> keys stored on the registration */
    public const array REGISTRATION_KEYS = ['contact_phone', 'contact_phone_owner', 'alt_phone', 'contact_email'];

    public function __construct(private SchoolSettings $settings, private AuditActorResolver $actors) {}

    public function allowed(Registration $registration): bool
    {
        return $this->settings->get('status_page.corrections_enabled', true) === true
            && $registration->status !== RegistrationStatus::Cancelled;
    }

    /**
     * The correctable fields the registration's form shows the public, in form order.
     *
     * @return list<FormField>
     */
    public function fields(Registration $registration): array
    {
        $keys = [...self::STUDENT_KEYS, ...self::REGISTRATION_KEYS];
        $form = ApplicantForm::fromVersion($registration->formDefinition);

        return array_values(array_filter(
            $form->publicFields(),
            static fn (FormField $field): bool => in_array($field->key, $keys, true),
        ));
    }

    /**
     * The fields for the page: props of the form field (region names as plain text) with the current value.
     *
     * @return list<array<string, mixed>>
     */
    public function props(Registration $registration, string $locale): array
    {
        $values = $this->values($registration);
        $props = [];

        foreach ($this->fields($registration) as $field) {
            $entry = $field->toProps($locale);
            unset($entry['lookup'], $entry['visible_if']);
            $entry['value'] = $values[$field->key] ?? null;
            $props[] = $entry;
        }

        return $props;
    }

    /**
     * Saves the corrections and returns the keys that changed (empty: nothing changed, nothing written).
     *
     * @param  array<array-key, mixed>  $input
     * @return list<string>
     *
     * @throws ValidationException
     */
    public function save(Registration $registration, array $input, string $locale): array
    {
        $fields = $this->fields($registration);
        $data = AnswerNormaliser::normalise($fields, $input);
        $validated = $this->validate($fields, $data, $locale);
        $current = $this->values($registration);
        $student = $registration->student;
        $changed = [];
        $studentChanges = [];
        $registrationChanges = [];

        foreach ($fields as $field) {
            if (! array_key_exists($field->key, $data)) {
                continue;
            }

            $new = $validated[$field->key] ?? null;
            $new = is_string($new) || $new === null ? $new : (string) $new;

            if ($new === ($current[$field->key] ?? null)) {
                continue;
            }

            $changed[] = $field->key;

            if (in_array($field->key, self::STUDENT_KEYS, true)) {
                $studentChanges[$field->key] = $new;

                if ($field->type === FieldType::Region) {
                    $studentChanges[$field->key.'_code'] = null;
                }
            } else {
                $registrationChanges[$field->key] = $field->key === 'contact_phone_owner'
                    ? (ContactPhoneOwner::tryFrom((string) $new) ?? ContactPhoneOwner::Other)
                    : $new;
            }
        }

        if ($changed === []) {
            return [];
        }

        $this->actors->actingAs(AuditActor::guest(), fn () => DB::connection('tenant')->transaction(
            function () use ($registration, $student, $studentChanges, $registrationChanges, $changed): void {
                if ($studentChanges !== [] && $student instanceof Student) {
                    $student->forceFill($studentChanges)->save();
                }

                if ($registrationChanges !== []) {
                    $registration->forceFill($registrationChanges)->save();
                }

                RegistrationHistory::query()->create([
                    'registration_id' => $registration->id,
                    'area' => self::HISTORY_AREA,
                    'from_value' => null,
                    'to_value' => implode(',', $changed),
                    'reason' => null,
                    'changed_by' => null,
                ]);
            },
        ));

        return $changed;
    }

    /**
     * Current values of the correctable keys as strings (null when empty).
     *
     * @return array<string, string|null>
     */
    private function values(Registration $registration): array
    {
        $values = [];
        $student = $registration->student;

        foreach (self::STUDENT_KEYS as $key) {
            $values[$key] = $student instanceof Student ? self::string($student->getAttribute($key)) : null;
        }

        foreach (self::REGISTRATION_KEYS as $key) {
            $values[$key] = self::string($registration->getAttribute($key));
        }

        return $values;
    }

    private static function string(mixed $value): ?string
    {
        if ($value instanceof BackedEnum) {
            $value = $value->value;
        }

        if (is_int($value)) {
            $value = (string) $value;
        }

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * The form's rules for these fields, without the region-code companions (a correction types a name) and
     * without show-if conditions (every correctable field is shown).
     *
     * @param  list<FormField>  $fields
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function validate(array $fields, array $data, string $locale): array
    {
        $rules = [];
        $attributes = [];
        $messages = [];
        $previous = App::getLocale();
        App::setLocale($locale);

        try {
            foreach ($fields as $field) {
                $fieldRules = FieldRules::for($field, false)[$field->key] ?? ['nullable'];
                $rules[$field->key] = array_values(array_filter(
                    $fieldRules,
                    static fn (mixed $rule): bool => ! is_string($rule) || ! str_starts_with($rule, 'exclude_unless:'),
                ));

                $label = FormField::text($field->label, $locale) ?? $field->key;
                $attributes[$field->key] = $label;

                if ($field->type === FieldType::Phone) {
                    $messages[$field->key.'.regex'] = trans('Pendaftaran.validation.phone', ['attribute' => $label]);
                }
            }

            $generic = trans('Pendaftaran.validation.rules');
            $validator = Validator::make($data, $rules, [...(is_array($generic) ? $generic : []), ...$messages], $attributes);

            /** @var array<string, mixed> $validated */
            $validated = $validator->validate();

            return $validated;
        } finally {
            App::setLocale($previous);
        }
    }
}
