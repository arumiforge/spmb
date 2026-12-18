<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Form;

use App\Modules\Pengaturan\Enums\FieldMode;
use App\Modules\Pengaturan\Enums\FieldType;
use App\Modules\Pengaturan\Forms\BuiltInField;
use App\Modules\Pengaturan\Forms\FieldCatalogue;

/**
 * One field of the applicant form as a school placed it (D-228): a built-in field (FieldCatalogue) with the mode and
 * text overrides of the form definition, or one of the school's own fields (`custom`, stored in
 * `registrations.custom_fields`). Labels, help and choice labels are `{id, en?, ar?}` arrays.
 */
final readonly class FormField
{
    /** Catalogue region level => `tingkat` of the region lookups (App\Modules\Referensi\Enums\RegionLevel). */
    public const array REGION_LEVELS = ['province' => 1, 'regency' => 2, 'district' => 3, 'village' => 4];

    /**
     * @param  array<string, string>  $label
     * @param  array<string, string>|null  $help
     * @param  list<array{value: string, label: array<string, string>}>  $choices
     * @param  array<string, mixed>  $hints  catalogue rule hints (max, digits, max_digits, between, level, email, past_date)
     * @param  array{field: string, equals: bool}|null  $visibleIf
     */
    public function __construct(
        public string $key,
        public FieldType $type,
        public FieldMode $mode,
        public bool $custom,
        public array $label,
        public ?array $help = null,
        public array $choices = [],
        public array $hints = [],
        public ?array $visibleIf = null,
        public bool $personal = false,
    ) {}

    /**
     * A field entry of a (normalised) form definition; null for an unknown built-in key.
     *
     * @param  array<mixed>  $entry  decoded JSON; every key is checked before use
     */
    public static function fromDefinition(array $entry): ?self
    {
        $key = is_string($entry['key'] ?? null) ? $entry['key'] : '';
        $mode = FieldMode::tryFrom(is_string($entry['mode'] ?? null) ? $entry['mode'] : '') ?? FieldMode::Optional;
        $visibleIf = is_array($entry['visible_if'] ?? null) && is_string($entry['visible_if']['field'] ?? null)
            ? ['field' => $entry['visible_if']['field'], 'equals' => (bool) ($entry['visible_if']['equals'] ?? true)]
            : null;
        $label = self::texts($entry['label'] ?? null);
        $help = self::texts($entry['help'] ?? null);

        if (($entry['custom'] ?? false) === true) {
            $type = FieldType::tryFrom(is_string($entry['type'] ?? null) ? $entry['type'] : '');

            if ($type === null || ! in_array($type, FieldType::custom(), true)) {
                return null;
            }

            $choices = [];

            foreach (is_array($entry['choices'] ?? null) ? $entry['choices'] : [] as $choice) {
                if (is_array($choice) && is_scalar($choice['value'] ?? null)) {
                    $choices[] = ['value' => (string) $choice['value'], 'label' => self::texts($choice['label'] ?? null)];
                }
            }

            return new self($key, $type, $mode, true, $label, $help === [] ? null : $help, $choices, [], $visibleIf);
        }

        $builtIn = FieldCatalogue::get($key);

        if (! $builtIn instanceof BuiltInField) {
            return null;
        }

        return new self(
            key: $key,
            type: $builtIn->type,
            mode: $builtIn->allows($mode) ? $mode : $builtIn->defaultMode,
            custom: false,
            label: [...$builtIn->label, ...$label],
            help: $help === [] ? $builtIn->help : [...($builtIn->help ?? []), ...$help],
            choices: array_map(
                static fn (string $value, array $text): array => ['value' => $value, 'label' => $text],
                array_map(strval(...), array_keys($builtIn->choices)),
                array_values($builtIn->choices),
            ),
            hints: $builtIn->rules,
            visibleIf: $visibleIf,
            personal: $builtIn->personal,
        );
    }

    /** Shown on the public form and accepted from public input (required or optional). */
    public function isPublic(): bool
    {
        return $this->mode->isPublic();
    }

    public function isRequired(): bool
    {
        return $this->mode === FieldMode::Required;
    }

    /**
     * Keys stored next to the field: the region code of a region field, the list entry of the origin school.
     *
     * @return list<string>
     */
    public function companions(): array
    {
        return match ($this->type) {
            FieldType::Region => [$this->key.'_code'],
            FieldType::School => ['origin_school_reference_id', 'origin_school_npsn', 'origin_school_type'],
            default => [],
        };
    }

    /**
     * @return list<string>
     */
    public function choiceValues(): array
    {
        return array_column($this->choices, 'value');
    }

    /**
     * Text in `$locale`, Indonesian when that language is missing.
     *
     * @param  array<string, string>|null  $texts
     */
    public static function text(?array $texts, string $locale): ?string
    {
        if ($texts === null || $texts === []) {
            return null;
        }

        return $texts[$locale] ?? $texts['id'] ?? (array_first($texts) ?? null);
    }

    /**
     * The field for the page, texts in `$locale`.
     *
     * @return array<string, mixed>
     */
    public function toProps(string $locale): array
    {
        $props = [
            'key' => $this->key,
            'type' => $this->type->value,
            'label' => self::text($this->label, $locale) ?? $this->key,
            'help' => self::text($this->help, $locale),
            'required' => $this->isRequired(),
            'custom' => $this->custom,
            'choices' => array_map(static fn (array $choice): array => [
                'value' => $choice['value'],
                'label' => self::text($choice['label'], $locale) ?? $choice['value'],
            ], $this->choices),
            'visible_if' => $this->visibleIf,
            'max' => is_int($this->hints['max'] ?? null) ? $this->hints['max'] : null,
            'digits' => is_int($this->hints['digits'] ?? null) ? $this->hints['digits'] : (is_int($this->hints['max_digits'] ?? null) ? $this->hints['max_digits'] : null),
        ];

        if ($this->type === FieldType::Region) {
            $props['lookup'] = [
                'search' => '/wilayah/cari',
                'list' => '/wilayah/daftar',
                'level' => self::REGION_LEVELS[is_string($this->hints['level'] ?? null) ? $this->hints['level'] : ''] ?? null,
                'code_key' => $this->key.'_code',
            ];
        }

        if ($this->type === FieldType::School) {
            $props['lookup'] = ['search' => '/sekolah-asal/cari'];
        }

        return $props;
    }

    /**
     * @return array<string, string>
     */
    private static function texts(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $texts = [];

        foreach (['id', 'en', 'ar'] as $locale) {
            if (is_string($value[$locale] ?? null) && trim($value[$locale]) !== '') {
                $texts[$locale] = trim($value[$locale]);
            }
        }

        return $texts;
    }
}
