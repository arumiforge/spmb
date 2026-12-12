<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Libraries;

use DateTimeImmutable;
use Modules\Pendaftaran\Models\ClassStatementModel;
use Modules\Pendaftaran\Models\ClassTypeModel;
use Modules\Pendaftaran\Services\RegistrationService;
use Modules\Referensi\Libraries\RegionInput;
use Modules\Referensi\Models\SchoolModel;

/**
 * Cleans and checks the public registration form /daftar (overhaul stage 5, D-107, D-115…D-120). The
 * posted names are the FormFields keys plus class_type_id, method, has_guardian, origin_school_id, the
 * region codes and statements (Pages/daftar/types.ts). Which fields are asked and required follows
 * FormFields (fields set to staff or hidden are ignored); messages come from Daftar.errors.* with the
 * labels of Daftar.fields.*, keyed by the posted name, so the page puts them on its fields.
 *
 * check() answers [data, errors]; toRegistration() turns the data into RegistrationService::register()'s
 * shape. Upload drafts are checked by the controller (they live in the session).
 *
 * Staff mode (`new RegistrationForm(staff: true)`, the backup form of D-119) also asks the fields set to
 * "staff only" (never required); check($posted, withClass: false) leaves out the class and the statements,
 * for corrections where the class is changed elsewhere.
 */
class RegistrationForm
{
    public const RELIGIONS = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];

    /**
     * Fields asked only after the answer "Ada wali" (has_guardian = 1).
     */
    public const GUARDIAN = ['guardian_name', 'guardian_relation', 'guardian_nik', 'guardian_phone'];

    /**
     * Guardians columns per relation: "<relation>_<column>" form fields.
     */
    private const GUARDIAN_COLUMNS = ['name', 'guardian_relation', 'nik', 'phone'];

    private const DIGITS = ['nik', 'nisn', 'kk_number', 'father_nik', 'mother_nik', 'guardian_nik', 'rt', 'rw', 'postal_code', 'child_order', 'siblings_count', 'graduation_year'];
    private const PHONES = ['phone', 'contact_phone', 'alt_phone', 'father_phone', 'mother_phone', 'guardian_phone'];

    /**
     * Format of each field: [check, parameter…].
     *
     * @var array<string, list<mixed>>
     */
    private const FORMATS = [
        'full_name'           => ['name', 100],
        'gender'              => ['in', ['L', 'P']],
        'birth_place'         => ['text', 60],
        'birth_date'          => ['birthDate'],
        'nisn'                => ['digits', 10],
        'nik'                 => ['digits', 16],
        'kk_number'           => ['digits', 16],
        'religion'            => ['in', self::RELIGIONS],
        'child_order'         => ['range', 0, 20],
        'siblings_count'      => ['range', 0, 20],
        'phone'               => ['phone'],
        'achievements'        => ['text', 2000],
        'address'             => ['text', 255],
        'rt'                  => ['maxDigits', 3],
        'rw'                  => ['maxDigits', 3],
        'village'             => ['text', 60],
        'district'            => ['text', 60],
        'regency'             => ['text', 60],
        'province'            => ['text', 60],
        'postal_code'         => ['digits', 5],
        'father_name'         => ['text', 100],
        'father_nik'          => ['digits', 16],
        'father_phone'        => ['phone'],
        'mother_name'         => ['text', 100],
        'mother_nik'          => ['digits', 16],
        'mother_phone'        => ['phone'],
        'guardian_name'       => ['text', 100],
        'guardian_relation'   => ['text', 30],
        'guardian_nik'        => ['digits', 16],
        'guardian_phone'      => ['phone'],
        'contact_phone'       => ['phone'],
        'contact_phone_owner' => ['in', RegistrationService::OWNERS],
        'alt_phone'           => ['phone'],
        'contact_email'       => ['email', 100],
        'origin_school_name'  => ['text', 150],
        'graduation_year'     => ['year'],
    ];

    /**
     * Fields answered by choosing (an empty one says "Pilih …" instead of "… wajib diisi").
     */
    private const CHOICES = ['gender', 'religion', 'contact_phone_owner'];

    /**
     * Fields parents may correct themselves on /cek-status/ubah (D-008): address and contact. Identity,
     * school and parent data stay with staff.
     */
    public const SELF_EDITABLE = ['address', 'rt', 'rw', 'village', 'district', 'regency', 'province', 'postal_code', 'phone', 'contact_phone', 'contact_phone_owner', 'alt_phone', 'contact_email'];

    private readonly FormFields $fields;

    public function __construct(?FormFields $fields = null, private readonly bool $staff = false)
    {
        $this->fields = $fields ?? new FormFields();
    }

    /**
     * FormFields keys on the public form (staff mode: the staff forms), in form order.
     *
     * @return list<string>
     */
    public function visible(): array
    {
        return $this->fields->visible($this->staff);
    }

    /**
     * Cleans and checks a posted form.
     *
     * @param array<string, mixed> $posted    Raw POST
     * @param bool                 $withClass false: only the method is checked, not the class and statements
     *
     * @return array{0: array<string, mixed>, 1: array<string, string>} [cleaned data, errors by posted name]
     */
    public function check(array $posted, bool $withClass = true): array
    {
        $fields = $this->visible();
        $data   = self::clean($posted, $fields);
        $errors = [];

        // "Ada wali?" (D-107): asked when a guardian field is on the form; "Tidak ada wali" clears them.
        $asksGuardian = array_intersect(self::GUARDIAN, $fields) !== [];
        $choice       = self::scalar($posted['has_guardian'] ?? '');

        if (! $asksGuardian) {
            $data['has_guardian'] = '0';
        } elseif ($choice === '0' || $choice === '1') {
            $data['has_guardian'] = $choice;
        } elseif ($choice === '') {
            $data['has_guardian'] = array_filter(self::GUARDIAN, static fn (string $f): bool => ($data[$f] ?? null) !== null) !== [] ? '1' : '0';
        } else {
            $data['has_guardian']   = '0';
            $errors['has_guardian'] = lang('Daftar.errors.choose', [self::lower(self::label('has_guardian'))]);
        }

        if ($data['has_guardian'] === '0') {
            foreach (self::GUARDIAN as $field) {
                $data[$field] = null;
            }
        }

        $checked = $data['has_guardian'] === '1' ? $fields : array_values(array_diff($fields, self::GUARDIAN));

        // Region codes from the picker become names (D-111); errors go under the text field.
        if (class_exists(RegionInput::class) && RegionInput::available()) {
            [$data, $regionErrors] = (new RegionInput())->resolve($posted, $data, $checked);
            $errors += $regionErrors;
        }

        foreach ($checked as $field) {
            if (isset($errors[$field])) {
                continue;
            }

            $error = $this->fieldError($field, $data[$field] ?? null, $data['has_guardian'] === '1');

            if ($error !== null) {
                $errors[$field] = $error;
            }
        }

        $errors += $this->parentNameError($data, $checked);

        [$data, $schoolError] = self::school($posted, $data, in_array('origin_school_name', $fields, true));
        $errors += $schoolError;

        [$data, $choiceErrors] = self::classAndStatements($posted, $data, $withClass);

        return [$data, $errors + $choiceErrors];
    }

    /**
     * The SELF_EDITABLE fields shown on the public form, in form order.
     *
     * @return list<string>
     */
    public function selfEditable(): array
    {
        return array_values(array_intersect($this->visible(), self::SELF_EDITABLE));
    }

    /**
     * Cleans and checks only $fields of a posted form (the same rules as check()).
     *
     * @param array<string, mixed> $posted
     * @param list<string>         $fields
     *
     * @return array{0: array<string, string|null>, 1: array<string, string>}
     */
    public function checkFields(array $posted, array $fields): array
    {
        $data   = self::clean($posted, $fields);
        $errors = [];

        foreach ($fields as $field) {
            $error = $this->fieldError($field, $data[$field] ?? null, false);

            if ($error !== null) {
                $errors[$field] = $error;
            }
        }

        return [$data, $errors];
    }

    /**
     * Trims and normalises the posted FormFields values of $fields (others are dropped): spaces collapsed,
     * dots and dashes out of number fields, phone numbers without separators, the email in lower case.
     * Empty values become null.
     *
     * @param array<string, mixed> $input
     * @param list<string>         $fields
     *
     * @return array<string, string|null>
     */
    public static function clean(array $input, array $fields): array
    {
        $out = [];

        foreach ($fields as $field) {
            $raw = self::scalar($input[$field] ?? '');

            if ($field === 'achievements') {
                $lines = array_map(static fn (string $line): string => trim(preg_replace('/[ \t]+/u', ' ', $line) ?? ''), explode("\n", str_replace("\r\n", "\n", $raw)));
                $value = trim(preg_replace("/\n{3,}/", "\n\n", implode("\n", $lines)) ?? '');
            } else {
                $value = preg_replace('/\s+/u', ' ', $raw) ?? '';
            }

            if (in_array($field, self::DIGITS, true)) {
                $value = preg_replace('/[\s.-]/', '', $value) ?? '';
            } elseif (in_array($field, self::PHONES, true)) {
                $value = self::normalisePhone($value);
            } elseif ($field === 'contact_email') {
                $value = mb_strtolower($value);
            } elseif ($field === 'gender') {
                $value = strtoupper($value);
            }

            $out[$field] = $value === '' ? null : $value;
        }

        return $out;
    }

    /**
     * "0812-3456 7890" → "081234567890"; "+62 812…" → "+62812…".
     */
    public static function normalisePhone(string $phone): string
    {
        return preg_replace('/[\s().-]/', '', $phone) ?? '';
    }

    /**
     * The checked data in the shape of RegistrationService::register(): student and registration columns,
     * guardians by relation, class, method and the ticked statements.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public static function toRegistration(array $data): array
    {
        $out = [];

        foreach ($data as $key => $value) {
            if (! str_starts_with($key, 'father_') && ! str_starts_with($key, 'mother_') && ! (str_starts_with($key, 'guardian_'))) {
                $out[$key] = $value;
            }
        }

        $guardians = [];

        foreach (['father', 'mother', 'guardian'] as $relation) {
            foreach (self::GUARDIAN_COLUMNS as $column) {
                $key = $column === 'guardian_relation' ? 'guardian_relation' : $relation . '_' . $column;

                if (($relation === 'guardian' || $column !== 'guardian_relation') && array_key_exists($key, $data)) {
                    $guardians[$relation][$column] = $data[$key];
                }
            }
        }

        // A parent whose fields were all left empty gets no row.
        $out['guardians'] = array_filter($guardians, static fn (array $values): bool => array_filter($values, static fn ($v): bool => $v !== null && $v !== '') !== []);

        return $out;
    }

    private function fieldError(string $field, ?string $value, bool $hasGuardian): ?string
    {
        $label = self::label($field);

        if ($value === null) {
            if ($field === 'guardian_name' && $hasGuardian) {
                return lang('Daftar.errors.guardianName');
            }

            // The previous school may come as an id from the list instead (school()).
            if (! $this->fields->requires($field) || $field === 'origin_school_name') {
                return null;
            }

            return in_array($field, self::CHOICES, true)
                ? lang('Daftar.errors.choose', [self::lower($label)])
                : lang('Daftar.errors.required', [$label]);
        }

        $format = self::FORMATS[$field] ?? ['text', 255];

        return match ($format[0]) {
            'name' => mb_strlen($value) > $format[1] ? lang('Daftar.errors.maxLength', [$label, $format[1]])
                : (preg_match("/\\A[\\p{L} .,'-]+\\z/u", $value) === 1 ? null : lang('Daftar.errors.fullName', [$label])),
            'text'      => mb_strlen($value) > $format[1] ? lang('Daftar.errors.maxLength', [$label, $format[1]]) : null,
            'in'        => in_array($value, $format[1], true) ? null : lang('Daftar.errors.choose', [self::lower($label)]),
            'digits'    => preg_match('/\A[0-9]{' . $format[1] . '}\z/', $value) === 1 ? null : lang('Daftar.errors.digits', [$label, $format[1]]),
            'maxDigits' => preg_match('/\A[0-9]+\z/', $value) !== 1 ? lang('Daftar.errors.number', [$label])
                : (strlen($value) > $format[1] ? lang('Daftar.errors.digitsMax', [$label, $format[1]]) : null),
            'range' => preg_match('/\A[0-9]{1,3}\z/', $value) === 1 && (int) $value >= $format[1] && (int) $value <= $format[2]
                ? null : lang('Daftar.errors.range', [$label, $format[1], $format[2]]),
            'phone'     => preg_match('/\A(\+62|62|0)8[0-9]{7,12}\z/', $value) === 1 ? null : lang('Daftar.errors.phone', [$label]),
            'email'     => filter_var($value, FILTER_VALIDATE_EMAIL) !== false && mb_strlen($value) <= $format[1] ? null : lang('Daftar.errors.email'),
            'birthDate' => self::birthDateValid($value) ? null : lang('Daftar.errors.birthDate'),
            'year'      => self::graduationYearValid($value) ? null : lang('Daftar.errors.graduationYear'),
            default     => null,
        };
    }

    /**
     * At least one parent or guardian name (D-107), under the first name field on the form.
     *
     * @param array<string, mixed> $data
     * @param list<string>         $checked
     *
     * @return array<string, string>
     */
    private function parentNameError(array $data, array $checked): array
    {
        $names = array_values(array_intersect(FormFields::PARENT_NAMES, $checked));

        if ($names === [] || array_filter($names, static fn (string $f): bool => ($data[$f] ?? null) !== null) !== []) {
            return [];
        }

        return [$names[0] => lang('Daftar.errors.parentName')];
    }

    /**
     * The previous school: an active school of the SD/MI list (origin_school_id; name, NPSN and level are
     * copied) or a typed name.
     *
     * @param array<string, mixed> $posted
     * @param array<string, mixed> $data
     *
     * @return array{0: array<string, mixed>, 1: array<string, string>}
     */
    private static function school(array $posted, array $data, bool $onForm): array
    {
        $data['origin_school_id']   = null;
        $data['origin_school_npsn'] = null;
        $data['origin_school_type'] = null;

        if (! $onForm) {
            return [$data, []];
        }

        $name = $data['origin_school_name'] ?? null;

        if (service('modules')->isEnabled('Referensi') && class_exists(SchoolModel::class)) {
            $schools = model(SchoolModel::class, false);
            $picked  = $schools->fromPicker($posted['origin_school_id'] ?? null, $name);
            $school  = $picked['origin_school_id'] === null ? null : $schools->find($picked['origin_school_id']);

            if ($school !== null) {
                $data['origin_school_id']   = (int) $school['id'];
                $data['origin_school_name'] = mb_substr((string) $school['name'], 0, 150);
                $data['origin_school_npsn'] = $school['npsn'] === null || $school['npsn'] === '' ? null : (string) $school['npsn'];
                $data['origin_school_type'] = mb_substr((string) $school['level'], 0, 10);

                return [$data, []];
            }
        }

        return $name === null ? [$data, ['origin_school_name' => lang('Daftar.errors.school')]] : [$data, []];
    }

    /**
     * The class (an active class_types row), the method and the ticked statements: every required
     * statement of the class must be ticked (D-116).
     *
     * @param array<string, mixed> $posted
     * @param array<string, mixed> $data
     *
     * @return array{0: array<string, mixed>, 1: array<string, string>}
     */
    private static function classAndStatements(array $posted, array $data, bool $withClass = true): array
    {
        $errors         = [];
        $method         = self::scalar($posted['method'] ?? '');
        $data['method'] = in_array($method, RegistrationService::METHODS, true) ? $method : null;

        if (! $withClass) {
            return $data['method'] === null ? [$data, ['method' => lang('Daftar.method.required')]] : [$data, []];
        }

        $classId = self::scalar($posted['class_type_id'] ?? '');
        $class   = ctype_digit($classId) ? model(ClassTypeModel::class, false)->find((int) $classId) : null;

        $data['class_type_id'] = $class !== null && (int) $class['is_active'] === 1 ? (int) $class['id'] : null;

        $ticked = $posted['statements'] ?? [];
        $ticked = is_array($ticked) ? $ticked : [$ticked];
        $ticked = array_values(array_unique(array_map('intval', array_filter($ticked, static fn ($id): bool => is_scalar($id) && ctype_digit((string) $id)))));

        $data['statements'] = $ticked;

        if ($data['class_type_id'] === null) {
            $errors['class_type_id'] = lang('Daftar.class.required');
        } else {
            foreach (model(ClassStatementModel::class, false)->forClass($data['class_type_id']) as $statement) {
                if ((int) $statement['is_required'] === 1 && ! in_array((int) $statement['id'], $ticked, true)) {
                    $errors['statements'] = lang('Daftar.errors.statements');
                    break;
                }
            }
        }

        if ($data['method'] === null) {
            $errors['method'] = lang('Daftar.method.required');
        }

        return [$data, $errors];
    }

    private static function birthDateValid(string $value): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if ($date === false || $date->format('Y-m-d') !== $value) {
            return false;
        }

        $today = new DateTimeImmutable('today');

        return $date <= $today->modify('-5 years') && $date >= $today->modify('-25 years');
    }

    private static function graduationYearValid(string $value): bool
    {
        if (preg_match('/\A[0-9]{4}\z/', $value) !== 1) {
            return false;
        }

        $now = (int) date('Y');

        return (int) $value >= $now - 10 && (int) $value <= $now + 2;
    }

    private static function label(string $field): string
    {
        return lang('Daftar.fields.' . $field);
    }

    /**
     * "Jenis kelamin" → "jenis kelamin" for "Pilih …" (keeps "NISN" and "WhatsApp" as they are).
     */
    private static function lower(string $label): string
    {
        $first = mb_substr($label, 0, 1);
        $next  = mb_substr($label, 1, 1);

        return $next !== '' && mb_strtoupper($next) === $next && mb_strtolower($next) !== $next ? $label : mb_strtolower($first) . mb_substr($label, 1);
    }

    private static function scalar(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
