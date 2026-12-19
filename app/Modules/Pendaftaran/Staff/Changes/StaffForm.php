<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Changes;

use App\Modules\Pendaftaran\Enums\GuardianRelation;
use App\Modules\Pendaftaran\Form\ApplicantForm;
use App\Modules\Pendaftaran\Form\FormField;
use App\Modules\Pendaftaran\Models\Guardian;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Enums\FieldMode;
use App\Modules\Pengaturan\Enums\FieldType;
use App\Modules\Pengaturan\Models\FormDefinition;
use BackedEnum;
use DateTimeInterface;

/**
 * The applicant form as staff see it on a registration (R13, D-251): the form version the registration was sent
 * with (or the current one), with the staff-only fields too. Hidden fields and the class choice are left out (the
 * class changes through ChangeClassOrWave). Reads a registration's answers under the form's keys and tells which
 * part of the record a key belongs to, so a change is written to the right row and its history area.
 *
 * Occupation, education, income and dependants are not form fields and never appear here (D-126, D-161).
 */
final readonly class StaffForm
{
    /** Answers stored on the student row (the form's keys equal the columns). */
    public const array STUDENT_FIELDS = [
        'full_name', 'gender', 'birth_place', 'birth_date', 'nik', 'nisn', 'kk_number', 'religion', 'address', 'rt',
        'rw', 'village', 'district', 'regency', 'province', 'village_code', 'district_code', 'regency_code',
        'province_code', 'postal_code', 'child_order', 'siblings_count', 'phone', 'achievements',
    ];

    /** Contact answers on the registration row. */
    public const array CONTACT_FIELDS = ['contact_phone', 'contact_phone_owner', 'alt_phone', 'contact_email'];

    /** Origin school answers on the registration row. */
    public const array ORIGIN_FIELDS = [
        'origin_school_name', 'origin_school_reference_id', 'origin_school_npsn', 'origin_school_type', 'graduation_year',
    ];

    /** Guardian answers: key prefix => relation; the rest of the key is the guardians column. */
    public const array GUARDIAN_PREFIXES = [
        'father' => GuardianRelation::Father,
        'mother' => GuardianRelation::Mother,
        'guardian' => GuardianRelation::Guardian,
    ];

    /** Areas of a change, as stored in `registration_history.area`. */
    public const string AREA_STUDENT = 'data_student';

    public const string AREA_GUARDIANS = 'data_guardians';

    public const string AREA_CONTACT = 'data_contact';

    public const string AREA_ORIGIN = 'data_origin_school';

    public const string AREA_CUSTOM = 'data_custom';

    /** Order of the data areas in the history. */
    public const array AREAS = [self::AREA_STUDENT, self::AREA_GUARDIANS, self::AREA_CONTACT, self::AREA_ORIGIN, self::AREA_CUSTOM];

    public function __construct(public ApplicantForm $form) {}

    public static function for(Registration $registration): self
    {
        $version = $registration->form_definition_id === null
            ? null
            : FormDefinition::query()->find($registration->form_definition_id);

        return new self($version instanceof FormDefinition ? ApplicantForm::fromVersion($version) : ApplicantForm::current());
    }

    /**
     * Fields staff may read and change: every mode but hidden, without the class choice.
     *
     * @return list<FormField>
     */
    public function fields(?string $stepKey = null): array
    {
        return array_values(array_filter(
            $this->form->fields($stepKey),
            static fn (FormField $field): bool => $field->mode !== FieldMode::Hidden && $field->type !== FieldType::ClassChoice,
        ));
    }

    public function field(string $key): ?FormField
    {
        foreach ($this->fields() as $field) {
            if ($field->key === $key || in_array($key, $field->companions(), true)) {
                return $field;
            }
        }

        return null;
    }

    /** The history area of an answer key. */
    public static function area(string $key): string
    {
        return match (true) {
            in_array($key, self::STUDENT_FIELDS, true) => self::AREA_STUDENT,
            in_array($key, self::CONTACT_FIELDS, true) => self::AREA_CONTACT,
            in_array($key, self::ORIGIN_FIELDS, true) => self::AREA_ORIGIN,
            $key === 'has_guardian' || self::guardianColumn($key) !== null => self::AREA_GUARDIANS,
            default => self::AREA_CUSTOM,
        };
    }

    /**
     * The relation and column of a guardian key (`mother_phone` → [mother, phone]), or null.
     *
     * @return array{0: GuardianRelation, 1: string}|null
     */
    public static function guardianColumn(string $key): ?array
    {
        foreach (self::GUARDIAN_PREFIXES as $prefix => $relation) {
            if (str_starts_with($key, $prefix.'_')) {
                $column = substr($key, strlen($prefix) + 1);

                if ($column === 'relation' && $relation === GuardianRelation::Guardian) {
                    return [$relation, 'guardian_relation'];
                }

                if (in_array($column, ['name', 'nik', 'phone'], true)) {
                    return [$relation, $column];
                }
            }
        }

        return null;
    }

    /**
     * Everything the form can show of a registration, under the form's keys (dates as `Y-m-d`, enums as values).
     *
     * @return array<string, mixed>
     */
    public static function answers(Registration $registration): array
    {
        $registration->loadMissing(['student', 'guardians']);
        $student = $registration->student;
        $answers = [];

        foreach (self::STUDENT_FIELDS as $column) {
            $answers[$column] = self::plain($student->getAttribute($column));
        }

        foreach ([...self::CONTACT_FIELDS, ...self::ORIGIN_FIELDS, 'has_guardian'] as $column) {
            $answers[$column] = self::plain($registration->getAttribute($column));
        }

        foreach (self::GUARDIAN_PREFIXES as $prefix => $relation) {
            $guardian = $registration->guardians->first(static fn (Guardian $row): bool => $row->relation === $relation);

            foreach (['name', 'nik', 'phone'] as $column) {
                $answers[$prefix.'_'.$column] = $guardian instanceof Guardian ? self::plain($guardian->getAttribute($column)) : null;
            }
        }

        $guardian = $registration->guardians->first(static fn (Guardian $row): bool => $row->relation === GuardianRelation::Guardian);
        $answers['guardian_relation'] = $guardian?->guardian_relation;

        foreach ($registration->custom_fields as $key => $value) {
            if (! array_key_exists($key, $answers)) {
                $answers[$key] = $value;
            }
        }

        return $answers;
    }

    /** A stored value as the form holds it. */
    public static function plain(mixed $value): mixed
    {
        return match (true) {
            $value instanceof BackedEnum => $value->value,
            $value instanceof DateTimeInterface => $value->format('Y-m-d'),
            default => $value,
        };
    }

    /** Whether two answers are the same after normalisation (`'5'` equals `5`, empty equals null). */
    public static function same(mixed $a, mixed $b): bool
    {
        $a = self::comparable($a);
        $b = self::comparable($b);

        return $a === $b;
    }

    private static function comparable(mixed $value): mixed
    {
        $value = self::plain($value);

        return match (true) {
            $value === null, $value === '' => null,
            is_bool($value) => $value,
            is_int($value), is_float($value) => (string) $value,
            is_string($value) => trim($value),
            is_array($value) => json_encode($value),
            default => $value,
        };
    }
}
