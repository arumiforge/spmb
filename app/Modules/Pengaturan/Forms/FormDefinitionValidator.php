<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Forms;

use App\Modules\Pengaturan\Enums\FieldMode;
use App\Modules\Pengaturan\Enums\FieldType;
use App\Modules\Pengaturan\Enums\SectionKind;

/**
 * Checks and normalises a form definition (D-228). Shape (JSON, snake_case):
 *
 *     { "steps": [ { "key": "student", "label": {"id": "…", "en"?: "…", "ar"?: "…"},
 *         "sections": [ { "key": "student", "label": {…}, "kind": "fields|documents|statements|summary",
 *           "fields": [                                   // only in "fields" sections
 *             { "key": "nisn", "mode": "required|optional|staff|hidden",
 *               "label"?: {…}, "help"?: {…},              // built-in: overrides of the catalogue text
 *               "visible_if"?: { "field": "has_guardian", "equals": true } },
 *             { "key": "hobi", "custom": true, "type": "text|number|choice|date|yes_no", "mode": "…",
 *               "label": {"id": "…"}, "help"?: {…}, "choices"?: [ { "value": "a", "label": {"id": "…"} } ] } ] } ] } ] }
 *
 * Rules: at least one step, each with at least one section; step keys, section keys and field keys unique; built-in
 * fields at most once and with an allowed mode; fixed built-ins present; own fields use a simple type and a key no
 * built-in uses, a `choice` field has two or more choices; every label has Indonesian text; `visible_if` points to a
 * yes/no field placed before; one of the parent names stays on the public form; at most one documents, statements and
 * summary section. Messages are friendly (`PengaturanFormulir.problems.*`) and keyed by the path in the definition.
 */
final class FormDefinitionValidator
{
    public const string KEY_PATTERN = '/^[a-z][a-z0-9_]{0,39}$/';

    public const int LABEL_MAX = 150;

    public const int HELP_MAX = 300;

    public const int CUSTOM_MAX = 40;

    public const int CHOICES_MAX = 30;

    private const array LOCALES = ['id', 'en', 'ar'];

    /** @var array<string, string> path => message */
    private array $problems = [];

    private string $locale = 'id';

    /**
     * Problems of the definition, keyed by the path (`steps.0.sections.1.fields.2.mode`); empty when it is fine.
     *
     * @param  string  $locale  language of the messages and of the labels they quote (`en` for the Platform Admin)
     * @return array<string, string>
     */
    public function problems(mixed $definition, string $locale = 'id'): array
    {
        $this->problems = [];
        $this->locale = $locale;

        if (! is_array($definition) || ! isset($definition['steps']) || ! is_array($definition['steps']) || ! array_is_list($definition['steps'])) {
            $this->add('steps', 'structure');

            return $this->problems;
        }

        if ($definition['steps'] === []) {
            $this->add('steps', 'steps_empty');

            return $this->problems;
        }

        $stepKeys = [];
        $sectionKeys = [];
        /** @var array<string, array{type: string, path: string}> $seen field key => type and path, in form order */
        $seen = [];
        $kinds = [];
        $custom = 0;

        foreach ($definition['steps'] as $s => $step) {
            $stepPath = "steps.{$s}";

            if (! is_array($step) || ! isset($step['sections']) || ! is_array($step['sections']) || ! array_is_list($step['sections'])) {
                $this->add($stepPath, 'structure');

                continue;
            }

            $this->key($step['key'] ?? null, $stepPath.'.key', $stepKeys, 'duplicate_step');
            $this->label($step['label'] ?? null, $stepPath.'.label', required: true);

            if ($step['sections'] === []) {
                $this->add($stepPath.'.sections', 'sections_empty', ['step' => $this->text($step['label'] ?? null)]);
            }

            foreach ($step['sections'] as $c => $section) {
                $sectionPath = "{$stepPath}.sections.{$c}";

                if (! is_array($section)) {
                    $this->add($sectionPath, 'structure');

                    continue;
                }

                $this->key($section['key'] ?? null, $sectionPath.'.key', $sectionKeys, 'duplicate_section');
                $this->label($section['label'] ?? null, $sectionPath.'.label', required: true);
                $kind = SectionKind::tryFrom(is_string($section['kind'] ?? null) ? $section['kind'] : SectionKind::Fields->value);

                if ($kind === null) {
                    $this->add($sectionPath.'.kind', 'structure');

                    continue;
                }

                if ($kind !== SectionKind::Fields) {
                    if (isset($kinds[$kind->value])) {
                        $this->add($sectionPath.'.kind', 'special_twice', ['section' => $this->text($section['label'] ?? null)]);
                    }

                    $kinds[$kind->value] = true;

                    if (($section['fields'] ?? []) !== []) {
                        $this->add($sectionPath.'.fields', 'structure');
                    }

                    continue;
                }

                $fields = $section['fields'] ?? [];

                if (! is_array($fields) || ! array_is_list($fields)) {
                    $this->add($sectionPath.'.fields', 'structure');

                    continue;
                }

                foreach ($fields as $f => $field) {
                    $fieldPath = "{$sectionPath}.fields.{$f}";

                    if (! is_array($field)) {
                        $this->add($fieldPath, 'structure');

                        continue;
                    }

                    if (($field['custom'] ?? false) === true) {
                        $custom++;
                    }

                    $this->field($field, $fieldPath, $seen);
                }
            }
        }

        foreach (FieldCatalogue::fixed() as $key) {
            if (! isset($seen[$key])) {
                $this->add('steps', 'fixed_missing', ['field' => $this->builtInLabel($key)]);
            }
        }

        if ($custom > self::CUSTOM_MAX) {
            $this->add('steps', 'custom_max', ['max' => self::CUSTOM_MAX]);
        }

        $this->parentNames($definition);

        return $this->problems;
    }

    /**
     * Canonical form of a valid definition: keys in a fixed order, empty translations dropped, built-in overrides that
     * equal the catalogue text dropped, `fields` only in field sections. Two definitions that ask the same thing
     * normalise to the same array.
     *
     * @param  array<mixed>  $definition
     * @return array{steps: list<array<string, mixed>>}
     */
    public static function normalise(array $definition): array
    {
        $steps = [];

        foreach (self::list($definition['steps'] ?? []) as $step) {
            $sections = [];

            foreach (self::list($step['sections'] ?? []) as $section) {
                $kind = SectionKind::tryFrom(is_string($section['kind'] ?? null) ? $section['kind'] : '') ?? SectionKind::Fields;
                $out = ['key' => self::string($section['key'] ?? ''), 'label' => self::translations($section['label'] ?? null), 'kind' => $kind->value];

                if ($kind === SectionKind::Fields) {
                    $out['fields'] = array_map(self::normaliseField(...), self::list($section['fields'] ?? []));
                }

                $sections[] = $out;
            }

            $steps[] = ['key' => self::string($step['key'] ?? ''), 'label' => self::translations($step['label'] ?? null), 'sections' => $sections];
        }

        return ['steps' => $steps];
    }

    /**
     * Every field entry of a definition in form order, with its step and section keys.
     *
     * @param  array<mixed>  $definition
     * @return list<array{step: string, section: string, field: array<string, mixed>}>
     */
    public static function fields(array $definition): array
    {
        $all = [];

        foreach (self::list($definition['steps'] ?? []) as $step) {
            foreach (self::list($step['sections'] ?? []) as $section) {
                foreach (self::list($section['fields'] ?? []) as $field) {
                    $all[] = ['step' => self::string($step['key'] ?? ''), 'section' => self::string($section['key'] ?? ''), 'field' => $field];
                }
            }
        }

        return $all;
    }

    /**
     * @param  array<string, mixed>  $field
     * @return array<string, mixed>
     */
    private static function normaliseField(array $field): array
    {
        $key = self::string($field['key'] ?? '');
        $custom = ($field['custom'] ?? false) === true;
        $builtIn = $custom ? null : FieldCatalogue::get($key);
        $out = ['key' => $key];
        $type = null;

        if ($custom) {
            $type = self::string($field['type'] ?? '');
            $out['custom'] = true;
            $out['type'] = $type;
        }

        $out['mode'] = self::string($field['mode'] ?? '');
        $label = self::translations($field['label'] ?? null);
        $help = self::translations($field['help'] ?? null);

        if ($builtIn instanceof BuiltInField) {
            $label = self::override($label, $builtIn->label);
            $help = self::override($help, $builtIn->help ?? []);
        }

        if ($label !== []) {
            $out['label'] = $label;
        }

        if ($help !== []) {
            $out['help'] = $help;
        }

        if ($type === FieldType::Choice->value) {
            $out['choices'] = array_map(static fn (array $choice): array => [
                'value' => self::string($choice['value'] ?? ''),
                'label' => self::translations($choice['label'] ?? null),
            ], self::list($field['choices'] ?? []));
        }

        if (is_array($field['visible_if'] ?? null)) {
            $out['visible_if'] = ['field' => self::string($field['visible_if']['field'] ?? ''), 'equals' => (bool) ($field['visible_if']['equals'] ?? true)];
        }

        return $out;
    }

    /**
     * @param  array<string, string>  $given
     * @param  array<string, string>  $default
     * @return array<string, string> the languages that differ from the default
     */
    private static function override(array $given, array $default): array
    {
        return array_filter($given, static fn (string $text, string $locale): bool => $text !== ($default[$locale] ?? null), ARRAY_FILTER_USE_BOTH);
    }

    /**
     * @return array<string, string> non-empty trimmed texts in id, en, ar order
     */
    private static function translations(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $out = [];

        foreach (self::LOCALES as $locale) {
            $text = is_string($value[$locale] ?? null) ? trim($value[$locale]) : '';

            if ($text !== '') {
                $out[$locale] = $text;
            }
        }

        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function list(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        /** @var list<array<string, mixed>> */
        return array_values(array_filter($value, is_array(...)));
    }

    private static function string(mixed $value): string
    {
        return is_string($value) ? trim($value) : (is_scalar($value) ? (string) $value : '');
    }

    /**
     * @param  array<mixed>  $field
     * @param  array<string, array{type: string, path: string}>  $seen
     */
    private function field(array $field, string $path, array &$seen): void
    {
        $key = $field['key'] ?? null;
        $custom = ($field['custom'] ?? false) === true;

        if (! is_string($key) || preg_match(self::KEY_PATTERN, $key) !== 1) {
            $this->add($path.'.key', 'structure');

            return;
        }

        $builtIn = FieldCatalogue::get($key);
        $name = $custom ? $this->text($field['label'] ?? null, $key) : $this->builtInLabel($key);

        if (isset($seen[$key])) {
            $this->add($path.'.key', 'duplicate_field', ['field' => $name]);

            return;
        }

        if ($custom && $builtIn instanceof BuiltInField) {
            $this->add($path.'.key', 'custom_key_taken', ['field' => $name]);

            return;
        }

        if (! $custom && ! $builtIn instanceof BuiltInField) {
            $this->add($path.'.key', 'unknown_field', ['field' => $key]);

            return;
        }

        $type = $builtIn instanceof BuiltInField ? $builtIn->type->value : (is_string($field['type'] ?? null) ? $field['type'] : '');

        if ($custom && ! in_array($type, FieldType::customValues(), true)) {
            $this->add($path.'.type', 'type_invalid', ['field' => $name]);
        }

        $mode = FieldMode::tryFrom(is_string($field['mode'] ?? null) ? $field['mode'] : '');

        if ($mode === null) {
            $this->add($path.'.mode', 'mode_invalid', ['field' => $name]);
        } elseif ($builtIn instanceof BuiltInField && ! $builtIn->allows($mode)) {
            $this->add($path.'.mode', $builtIn->isFixed() ? 'mode_fixed' : 'mode_not_allowed', [
                'field' => $name,
                'mode' => (string) __('PengaturanFormulir.modes.'.$mode->value, [], $this->locale),
            ]);
        }

        $this->label($field['label'] ?? null, $path.'.label', required: $custom);
        $this->label($field['help'] ?? null, $path.'.help', required: false, max: self::HELP_MAX);

        if ($custom && $type === FieldType::Choice->value) {
            $this->choices($field['choices'] ?? null, $path.'.choices', $name);
        }

        if (array_key_exists('visible_if', $field)) {
            $condition = $field['visible_if'];
            $target = is_array($condition) && is_string($condition['field'] ?? null) ? $condition['field'] : null;

            if ($target === null || ! isset($seen[$target]) || $seen[$target]['type'] !== FieldType::YesNo->value || ! is_bool($condition['equals'] ?? true)) {
                $this->add($path.'.visible_if', 'visible_if_invalid', ['field' => $name]);
            }
        }

        $seen[$key] = ['type' => $type, 'path' => $path];
    }

    private function choices(mixed $choices, string $path, string $name): void
    {
        if (! is_array($choices) || ! array_is_list($choices) || count($choices) < 2) {
            $this->add($path, 'choices_needed', ['field' => $name]);

            return;
        }

        if (count($choices) > self::CHOICES_MAX) {
            $this->add($path, 'choices_max', ['field' => $name, 'max' => self::CHOICES_MAX]);
        }

        $values = [];

        foreach ($choices as $i => $choice) {
            $value = is_array($choice) && is_string($choice['value'] ?? null) ? trim($choice['value']) : '';

            if ($value === '' || mb_strlen($value) > 60) {
                $this->add("{$path}.{$i}.value", 'choice_label', ['field' => $name]);

                continue;
            }

            if (isset($values[$value])) {
                $this->add("{$path}.{$i}.value", 'choice_duplicate', ['field' => $name, 'choice' => $value]);
            }

            $values[$value] = true;
            $this->label(is_array($choice) ? ($choice['label'] ?? null) : null, "{$path}.{$i}.label", required: true);
        }
    }

    /**
     * @param  array<string, true>  $keys
     */
    private function key(mixed $key, string $path, array &$keys, string $duplicate): void
    {
        if (! is_string($key) || preg_match(self::KEY_PATTERN, $key) !== 1) {
            $this->add($path, 'structure');

            return;
        }

        if (isset($keys[$key])) {
            $this->add($path, $duplicate);
        }

        $keys[$key] = true;
    }

    private function label(mixed $label, string $path, bool $required, int $max = self::LABEL_MAX): void
    {
        if ($label === null && ! $required) {
            return;
        }

        if (! is_array($label)) {
            $this->add($path.'.id', 'label_required');

            return;
        }

        $id = is_string($label['id'] ?? null) ? trim($label['id']) : '';

        if ($required && $id === '') {
            $this->add($path.'.id', 'label_required');
        }

        foreach (self::LOCALES as $locale) {
            $text = $label[$locale] ?? null;

            if ($text !== null && (! is_string($text) || mb_strlen($text) > $max)) {
                $this->add("{$path}.{$locale}", 'label_too_long', ['max' => $max]);
            }
        }
    }

    /**
     * @param  array<mixed>  $definition
     */
    private function parentNames(array $definition): void
    {
        $modes = [];

        foreach (self::fields($definition) as $entry) {
            $key = $entry['field']['key'] ?? null;

            if (is_string($key) && in_array($key, FieldCatalogue::PARENT_NAMES, true) && ($entry['field']['custom'] ?? false) !== true) {
                $modes[] = FieldMode::tryFrom(is_string($entry['field']['mode'] ?? null) ? $entry['field']['mode'] : '');
            }
        }

        foreach ($modes as $mode) {
            if ($mode?->isPublic() === true) {
                return;
            }
        }

        $this->add('steps', 'parent_name');
    }

    private function builtInLabel(string $key): string
    {
        $label = FieldCatalogue::get($key)?->label;

        return $label[$this->locale] ?? $label['id'] ?? $key;
    }

    private function text(mixed $label, string $fallback = ''): string
    {
        if (! is_array($label)) {
            return $fallback;
        }

        $text = $label[$this->locale] ?? $label['id'] ?? null;

        return is_string($text) && trim($text) !== '' ? trim($text) : (is_string($label['id'] ?? null) ? $label['id'] : $fallback);
    }

    /**
     * @param  array<string, int|string>  $replace
     */
    private function add(string $path, string $problem, array $replace = []): void
    {
        $this->problems[$path] ??= (string) __('PengaturanFormulir.problems.'.$problem, $replace, $this->locale);
    }
}
