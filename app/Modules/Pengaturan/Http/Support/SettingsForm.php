<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Http\Support;

use App\Platform\Settings\Contracts\SchoolSettings;
use App\Platform\Settings\Contracts\SettingDefinition;
use App\Platform\Settings\Contracts\SettingType;
use App\Platform\Settings\SettingCaster;
use App\Platform\Settings\SettingsCatalogue;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reads and writes a settings page through the school settings store (audited, D-183, D-224). A page names its
 * fields as `form field => catalogue key`; field names never contain dots, because the form library reads dots as
 * nested values. Every value is validated by its catalogue definition (type, rules, choices) before anything is
 * written, so a page with one wrong field saves nothing; errors come back under the form field name.
 *
 * Rules: an empty value removes the stored one (the catalogue default applies again); a value set by the server's
 * environment is read-only and skipped; a secret is never sent to the page — an empty secret keeps the stored one,
 * and the field name listed in `forget` clears it.
 */
final readonly class SettingsForm
{
    public function __construct(
        private SchoolSettings $settings,
        private SettingsCatalogue $catalogue,
        private SettingCaster $caster,
    ) {}

    /**
     * Field descriptions for SettingField on the page (components/SettingField.tsx).
     *
     * @param  array<string, string>  $fields  form field => catalogue key
     * @param  array<string, array<string, string>>  $choiceLabels  form field => choice => label
     * @param  array<string, list<string>>  $limitChoices  form field => the choices the page may offer
     * @return list<array{name: string, key: string, label: string, type: string, readOnly: bool, filled: bool, choices: list<array{value: string, label: string}>}>
     */
    public function fields(array $fields, array $choiceLabels = [], array $limitChoices = []): array
    {
        $result = [];

        foreach ($fields as $name => $key) {
            $value = $this->settings->value($key);
            $definition = $value->definition;
            $choices = $definition->choices;

            if (array_key_exists($name, $limitChoices)) {
                $choices = array_values(array_intersect($choices, $limitChoices[$name]));
            }

            $result[] = [
                'name' => $name,
                'key' => $key,
                'label' => $definition->label ?? $key,
                'type' => $definition->isSecret() ? SettingType::Secret->value : $definition->type->value,
                'readOnly' => $value->isReadOnly(),
                'filled' => $definition->isSecret() && $value->value !== null && $value->value !== '',
                'choices' => array_map(static fn (string $choice): array => [
                    'value' => $choice,
                    'label' => $choiceLabels[$name][$choice] ?? $choice,
                ], $choices),
            ];
        }

        return $result;
    }

    /**
     * The current values for the form's default values; secrets are always empty.
     *
     * @param  array<string, string>  $fields
     * @return array<string, mixed>
     */
    public function values(array $fields): array
    {
        $values = [];

        foreach ($fields as $name => $key) {
            $value = $this->settings->value($key);
            $values[$name] = $value->definition->isSecret() ? '' : $this->forForm($value->definition, $value->value);
        }

        return $values;
    }

    /**
     * Validates every field against the catalogue, then writes them in one transaction (unchanged values write
     * nothing and log nothing).
     *
     * @param  array<string, string>  $fields
     * @param  array<mixed>  $input  form field => value (missing fields are left alone; other keys are ignored)
     * @param  list<string>  $forget  secret fields to clear
     *
     * @throws ValidationException under the form field names
     */
    public function save(array $fields, array $input, array $forget = []): void
    {
        $writes = [];
        $errors = [];

        foreach ($fields as $name => $key) {
            $value = $this->settings->value($key);

            if ($value->isReadOnly()) {
                continue;
            }

            $definition = $value->definition;

            if ($definition->isSecret()) {
                if (in_array($name, $forget, true)) {
                    $writes[$key] = null;

                    continue;
                }

                $new = $input[$name] ?? null;

                if (! is_string($new) || trim($new) === '') {
                    continue;
                }
            } elseif (! array_key_exists($name, $input)) {
                continue;
            }

            $new = $this->fromForm($definition, $input[$name]);

            if ($this->isEmpty($new)) {
                $writes[$key] = null;

                continue;
            }

            try {
                $this->caster->validate($definition, $new);
                $writes[$key] = ['value' => $new];
            } catch (ValidationException $exception) {
                $errors[$name] = self::messages($exception);
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        DB::connection('tenant')->transaction(function () use ($writes): void {
            foreach ($writes as $key => $write) {
                if ($write === null) {
                    $this->settings->forget($key);
                } else {
                    $this->settings->set($key, $write['value']);
                }
            }
        });
    }

    /**
     * The messages of a validation failure, once each, for showing them under one form field.
     *
     * @return list<string>
     */
    public static function messages(ValidationException $exception): array
    {
        return array_values(array_unique(array_filter(Arr::flatten($exception->errors()), is_string(...))));
    }

    /**
     * School settings changed with `$permission` (optionally only keys starting with `$prefix`), in catalogue order.
     *
     * @return array<string, SettingDefinition>
     */
    public function definitionsFor(string $permission, string $prefix = ''): array
    {
        return array_filter(
            $this->catalogue->forScope($this->settings->scope()),
            static fn (SettingDefinition $definition): bool => $definition->permission === $permission
                && ($prefix === '' || str_starts_with($definition->key, $prefix)),
        );
    }

    private function forForm(SettingDefinition $definition, mixed $value): mixed
    {
        return match ($definition->type) {
            SettingType::Boolean => (bool) $value,
            SettingType::List, SettingType::IntegerList => is_array($value) ? array_values($value) : [],
            SettingType::Translated => [
                'id' => is_array($value) && is_string($value['id'] ?? null) ? $value['id'] : '',
                'en' => is_array($value) && is_string($value['en'] ?? null) ? $value['en'] : '',
                'ar' => is_array($value) && is_string($value['ar'] ?? null) ? $value['ar'] : '',
            ],
            SettingType::Json => is_array($value) ? $value : [],
            SettingType::Integer => is_int($value) ? $value : null,
            default => is_scalar($value) ? (string) $value : '',
        };
    }

    /**
     * Form values back to what the store expects: blank translations dropped, numbers from number inputs.
     */
    private function fromForm(SettingDefinition $definition, mixed $value): mixed
    {
        if ($definition->type === SettingType::Translated && is_array($value)) {
            return array_filter(
                array_map(static fn (mixed $text): mixed => is_string($text) ? trim($text) : $text, $value),
                static fn (mixed $text): bool => $text !== null && $text !== '',
            );
        }

        if ($definition->type === SettingType::Json && is_array($value) && ! array_is_list($value)) {
            return array_filter($value, static fn (mixed $item): bool => $item !== null && $item !== '');
        }

        if ($definition->type === SettingType::Integer && is_string($value) && preg_match('/^-?\d+$/', trim($value)) === 1) {
            return (int) trim($value);
        }

        return $value;
    }

    private function isEmpty(mixed $value): bool
    {
        return $value === null || $value === [] || (is_string($value) && trim($value) === '');
    }
}
