<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Libraries;

/**
 * Registry of the registration form fields (D-037, D-120, D-126) and how each one is asked:
 * required, optional, staff (filled by school staff only, not on the public form) or hidden.
 *
 * Keys are columns: students and registrations columns as they are, guardians columns as
 * "<relation>_<column>" (father_name, mother_phone, guardian_relation). Core fields are always
 * required and cannot be configured. Not form fields here: the school's NPSN and type (copied from
 * the SD/MI list, see DERIVED), region codes (set by the region picker) and occupation, education
 * and income, which moved to the re-registration interview (D-126).
 *
 * The choices live in setting('Pendaftaran.formFields') as a map field => mode. Installations
 * that saved the older lists (requiredFields, hiddenFields, staffOnlyFields) keep their choices
 * until the page is saved again; fields those lists did not know get their registry default.
 */
class FormFields
{
    public const MODES = ['required', 'optional', 'staff', 'hidden'];

    /**
     * Form sections in order (the steps of the public form in stage 5).
     */
    public const SECTIONS = ['student', 'address', 'parents', 'contact', 'school'];

    /**
     * Parent/guardian names: at least one of them stays on the public form.
     */
    public const PARENT_NAMES = ['father_name', 'mother_name', 'guardian_name'];

    /**
     * Copied from the SD/MI list when a school is picked; never asked, so never configurable.
     */
    public const DERIVED = ['origin_school_npsn', 'origin_school_type'];

    /**
     * Fields the older settings lists knew (before stage 4): when only those lists are saved, a field
     * of this list that is in none of them was optional.
     */
    private const LEGACY_FIELDS = [
        'nisn', 'nik', 'kk_number', 'religion', 'village', 'district', 'regency', 'province', 'phone',
        'father_name', 'mother_name', 'guardian_name', 'guardian_relation', 'graduation_year',
    ];

    /**
     * Old field keys of the lists before stage 4 and their column now.
     */
    private const LEGACY_KEYS = ['parent_email' => 'contact_email'];

    /**
     * field => [section, default mode, core]. Core fields are always required.
     *
     * @var array<string, array{0: string, 1: string, 2?: bool}>
     */
    private const FIELDS = [
        'full_name'           => ['student', 'required', true],
        'gender'              => ['student', 'required', true],
        'birth_place'         => ['student', 'required', true],
        'birth_date'          => ['student', 'required', true],
        'nisn'                => ['student', 'required'],
        'nik'                 => ['student', 'optional'],
        'kk_number'           => ['student', 'optional'],
        'religion'            => ['student', 'optional'],
        'child_order'         => ['student', 'optional'],
        'siblings_count'      => ['student', 'optional'],
        'phone'               => ['student', 'optional'],
        'achievements'        => ['student', 'optional'],
        'address'             => ['address', 'required', true],
        'rt'                  => ['address', 'optional'],
        'rw'                  => ['address', 'optional'],
        'village'             => ['address', 'optional'],
        'district'            => ['address', 'optional'],
        'regency'             => ['address', 'optional'],
        'province'            => ['address', 'optional'],
        'postal_code'         => ['address', 'optional'],
        'father_name'         => ['parents', 'optional'],
        'father_nik'          => ['parents', 'optional'],
        'father_phone'        => ['parents', 'optional'],
        'mother_name'         => ['parents', 'optional'],
        'mother_nik'          => ['parents', 'optional'],
        'mother_phone'        => ['parents', 'optional'],
        'guardian_name'       => ['parents', 'optional'],
        'guardian_relation'   => ['parents', 'optional'],
        'guardian_nik'        => ['parents', 'optional'],
        'guardian_phone'      => ['parents', 'optional'],
        'contact_phone'       => ['contact', 'required', true],
        'contact_phone_owner' => ['contact', 'required'],
        'alt_phone'           => ['contact', 'optional'],
        'contact_email'       => ['contact', 'optional'],
        'origin_school_name'  => ['school', 'required', true],
        'graduation_year'     => ['school', 'optional'],
    ];

    /**
     * @var array<string, string> field => mode, every field
     */
    private array $modes;

    /**
     * @param array<string, string>|null $map field => mode; defaults to the saved settings
     */
    public function __construct(?array $map = null)
    {
        $map ??= self::savedMap();
        $this->modes = [];

        foreach (self::FIELDS as $field => $definition) {
            $mode = self::isCore($field) ? 'required' : ($map[$field] ?? $definition[1]);

            $this->modes[$field] = in_array($mode, self::MODES, true) ? $mode : $definition[1];
        }
    }

    /**
     * Every field key in form order.
     *
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::FIELDS);
    }

    /**
     * Fields whose mode comes from settings.
     *
     * @return list<string>
     */
    public static function configurable(): array
    {
        return array_values(array_filter(self::keys(), static fn (string $field): bool => ! self::isCore($field)));
    }

    public static function exists(string $field): bool
    {
        return isset(self::FIELDS[$field]);
    }

    public static function isCore(string $field): bool
    {
        return (self::FIELDS[$field][2] ?? false) === true;
    }

    public static function section(string $field): ?string
    {
        return self::FIELDS[$field][0] ?? null;
    }

    public static function defaultMode(string $field): ?string
    {
        return isset(self::FIELDS[$field]) ? (self::isCore($field) ? 'required' : self::FIELDS[$field][1]) : null;
    }

    /**
     * Modes the school may choose for a field: none for core fields.
     *
     * @return list<string>
     */
    public static function allowedModes(string $field): array
    {
        return self::exists($field) && ! self::isCore($field) ? self::MODES : [];
    }

    /**
     * Field label (Pendaftaran.fields.<key>).
     */
    public static function label(string $field): string
    {
        return lang('Pendaftaran.fields.' . $field);
    }

    /**
     * required | optional | staff | hidden; core fields are always required.
     */
    public function mode(string $field): string
    {
        return $this->modes[$field] ?? 'hidden';
    }

    /**
     * @return array<string, string> field => mode, every field in form order
     */
    public function modes(): array
    {
        return $this->modes;
    }

    /**
     * Whether the field is on the form: the public form by default, or the staff forms.
     */
    public function shows(string $field, bool $staff = false): bool
    {
        $mode = $this->mode($field);

        return $mode !== 'hidden' && ($staff || $mode !== 'staff');
    }

    public function requires(string $field): bool
    {
        return $this->mode($field) === 'required';
    }

    /**
     * Fields shown on the public form (or the staff forms), in form order.
     *
     * @return list<string>
     */
    public function visible(bool $staff = false): array
    {
        return array_values(array_filter(self::keys(), fn (string $field): bool => $this->shows($field, $staff)));
    }

    /**
     * Configurable fields with their mode (what the settings page saves).
     *
     * @return array<string, string>
     */
    public function configurableMap(): array
    {
        return array_intersect_key($this->modes, array_flip(self::configurable()));
    }

    /**
     * Checks posted modes (field => mode) of the settings page.
     *
     * @param array<string, mixed> $posted
     *
     * @return array{0: array<string, string>, 1: array<string, string>} [configurable field => mode, errors keyed "fields.<field>"]
     */
    public static function check(array $posted): array
    {
        $modes  = [];
        $errors = [];

        foreach (self::configurable() as $field) {
            $mode = $posted[$field] ?? self::defaultMode($field);

            if (! is_string($mode) || ! in_array($mode, self::allowedModes($field), true)) {
                $errors['fields.' . $field] = lang('Pendaftaran.registrationSettings.modeInvalid');
                $mode                       = (string) self::defaultMode($field);
            }

            $modes[$field] = $mode;
        }

        $publicNames = array_filter(self::PARENT_NAMES, static fn (string $field): bool => in_array($modes[$field], ['required', 'optional'], true));

        if ($publicNames === []) {
            $errors['fields.father_name'] = lang('Pendaftaran.registrationSettings.parentNameNeeded');
        }

        return [$modes, $errors];
    }

    /**
     * The saved choices: the map of stage 4, else the older lists translated to it.
     *
     * @return array<string, string>
     */
    public static function savedMap(): array
    {
        $map = setting('Pendaftaran.formFields');

        if (is_array($map) && $map !== []) {
            return array_filter($map, static fn ($mode, $field): bool => is_string($field) && is_string($mode), ARRAY_FILTER_USE_BOTH);
        }

        return self::fromLegacyLists(
            (array) setting('Pendaftaran.requiredFields'),
            (array) setting('Pendaftaran.hiddenFields'),
            (array) setting('Pendaftaran.staffOnlyFields'),
        );
    }

    /**
     * The older lists as a map: hidden wins over staff, staff over required (as before); a field the
     * lists knew that is in none of them was optional.
     *
     * @param list<mixed> $required
     * @param list<mixed> $hidden
     * @param list<mixed> $staffOnly
     *
     * @return array<string, string>
     */
    public static function fromLegacyLists(array $required, array $hidden, array $staffOnly): array
    {
        $rename = static fn (array $list): array => array_map(static fn ($field): string => self::LEGACY_KEYS[(string) $field] ?? (string) $field, $list);
        $map    = array_fill_keys(self::LEGACY_FIELDS, 'optional');

        foreach (['required' => $rename($required), 'staff' => $rename($staffOnly), 'hidden' => $rename($hidden)] as $mode => $fields) {
            foreach ($fields as $field) {
                if (self::exists($field) && ! self::isCore($field)) {
                    $map[$field] = $mode;
                }
            }
        }

        return $map;
    }
}
