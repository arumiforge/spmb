<?php

declare(strict_types=1);

namespace App\Central\Settings;

use App\Platform\Settings\Contracts\PlatformSettings;
use App\Platform\Settings\Contracts\SettingDefinition;
use App\Platform\Settings\Contracts\SettingScope;
use App\Platform\Settings\Contracts\SettingType;
use App\Platform\Settings\EnvironmentOverrides;
use App\Platform\Settings\SettingCaster;
use App\Platform\Settings\SettingsCatalogue;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use JsonException;

/**
 * The platform settings page as data, driven by the catalogue (rewrite plan §5.1): the `platform.*` keys grouped by
 * their second segment (`platform.<group>.<field>`), in catalogue order, so a new platform key shows up without a
 * change to the page.
 *
 * Three kinds of field:
 * - editable: the current value goes to the browser in its form shape (lists as "30, 14, 7", JSON as text);
 * - secret: write-only. The browser only learns whether a value is set; an empty input keeps it, `clear` removes it;
 * - locked: set by an environment variable (F-005) or only by the server (`SettingsCatalogue::ENV_ONLY`). Shown
 *   read-only; secrets and server-only keys show only whether they are set, never the value.
 *
 * Writes go through the settings store, which encrypts secrets and dispatches SettingChanged; the audit listener
 * writes one `central_audit_logs` row per changed key with secrets masked (D-184).
 *
 * @phpstan-type Field array{
 *     name: string,
 *     key: string,
 *     label: string,
 *     hint: string|null,
 *     type: string,
 *     choices: list<string>,
 *     nullable: bool,
 *     secret: bool,
 *     locked: 'env'|'server'|null,
 *     env: string|null,
 *     value: string|bool|null,
 *     filled: bool,
 * }
 * @phpstan-type Group array{id: string, title: string, description: string|null, fields: list<Field>}
 */
final readonly class PlatformSettingsForm
{
    private const int JSON_FLAGS = JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT;

    public function __construct(
        private SettingsCatalogue $catalogue,
        private PlatformSettings $settings,
        private EnvironmentOverrides $environment,
        private SettingCaster $caster,
    ) {}

    /**
     * Platform definitions per group, in catalogue order.
     *
     * @return array<string, list<SettingDefinition>>
     */
    public function definitions(): array
    {
        $groups = [];

        foreach ($this->catalogue->forScope(SettingScope::Platform) as $key => $definition) {
            $parts = explode('.', $key, 3);

            if (count($parts) < 3) {
                continue;
            }

            $groups[$parts[1]][] = $definition;
        }

        return $groups;
    }

    public function hasGroup(string $group): bool
    {
        return array_key_exists($group, $this->definitions());
    }

    /**
     * The page's groups. Never holds a secret value or the value of a server-only key.
     *
     * @return list<Group>
     */
    public function groups(): array
    {
        $groups = [];

        foreach ($this->definitions() as $group => $definitions) {
            $groups[] = [
                'id' => $group,
                'title' => $this->groupTitle($group),
                'description' => $this->line('groups.'.$group.'.description'),
                'fields' => array_map(fn (SettingDefinition $definition): array => $this->field($group, $definition), $definitions),
            ];
        }

        return $groups;
    }

    public function groupTitle(string $group): string
    {
        return $this->line('groups.'.$group.'.title') ?? $group;
    }

    /**
     * Checks every field of the group first, then writes the changed ones in one transaction. Fields missing from
     * `$values` are left as they are; an empty secret keeps its value; `$clear[field]` removes a stored secret.
     *
     * @param  array<array-key, mixed>  $values
     * @param  array<array-key, mixed>  $clear
     * @return int the number of keys changed
     *
     * @throws ValidationException with errors under `values.<field>`
     */
    public function save(string $group, array $values, array $clear): int
    {
        $errors = [];
        /** @var list<array{string, bool, mixed}> $writes key, forget?, stored value */
        $writes = [];

        foreach ($this->definitions()[$group] ?? [] as $definition) {
            $field = $this->fieldName($group, $definition);
            $present = Arr::has($values, $field);
            $input = $present ? data_get($values, $field) : null;
            $clearing = $definition->isSecret() && filter_var(data_get($clear, $field), FILTER_VALIDATE_BOOLEAN);

            if ($this->locked($definition) !== null) {
                if ($clearing || ($present && ! $this->isEmpty($input))) {
                    $errors['values.'.$field] = [$this->message('errors.locked', $definition)];
                }

                continue;
            }

            if ($definition->isSecret()) {
                if ($clearing) {
                    if ($this->settings->has($definition->key)) {
                        $writes[] = [$definition->key, true, null];
                    }

                    continue;
                }

                if (! $present || $this->isEmpty($input)) {
                    continue;
                }
            } elseif (! $present) {
                continue;
            }

            try {
                $stored = $this->caster->validate($definition, $this->fromForm($definition, $input));
            } catch (ValidationException $exception) {
                $errors['values.'.$field] = array_values(Arr::flatten($exception->errors()));

                continue;
            } catch (JsonException) {
                $errors['values.'.$field] = [$this->message('errors.json', $definition)];

                continue;
            }

            if ($stored === null) {
                if ($this->settings->has($definition->key)) {
                    $writes[] = [$definition->key, true, null];
                }

                continue;
            }

            if (! $definition->isSecret() && $this->caster->cast($definition, $stored) === $this->settings->value($definition->key)->value) {
                continue;
            }

            $writes[] = [$definition->key, false, $stored];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        DB::connection('central')->transaction(function () use ($writes): void {
            foreach ($writes as [$key, $forget, $stored]) {
                if ($forget) {
                    $this->settings->forget($key);
                } else {
                    $this->settings->set($key, $stored);
                }
            }
        });

        return count($writes);
    }

    /**
     * @return Field
     */
    private function field(string $group, SettingDefinition $definition): array
    {
        $name = $this->fieldName($group, $definition);
        $locked = $this->locked($definition);
        $current = $this->settings->value($definition->key)->value;
        // Secrets and server-only keys never leave the server; the page only learns whether they are set.
        $hidden = $definition->isSecret() || $locked === 'server';

        return [
            'name' => $name,
            'key' => $definition->key,
            'label' => $definition->label ?? $definition->key,
            'hint' => $this->line('hints.'.$group.'.'.$name),
            'type' => $definition->type->value,
            'choices' => $definition->choices,
            'nullable' => $definition->default === null,
            'secret' => $definition->isSecret(),
            'locked' => $locked,
            'env' => $definition->env,
            'value' => $hidden ? null : $this->toForm($definition, $current),
            'filled' => ! $this->isEmpty($current),
        ];
    }

    /**
     * `server` for keys only the server sets, `env` for keys whose environment variable is set now, else null.
     *
     * @return 'env'|'server'|null
     */
    private function locked(SettingDefinition $definition): ?string
    {
        if ($this->catalogue->isEnvOnly($definition->key)) {
            return 'server';
        }

        return $this->environment->has($definition) ? 'env' : null;
    }

    private function fieldName(string $group, SettingDefinition $definition): string
    {
        return substr($definition->key, strlen('platform.'.$group.'.'));
    }

    /**
     * A typed value in the shape the form edits: switches as booleans, everything else as text.
     */
    private function toForm(SettingDefinition $definition, mixed $value): string|bool
    {
        return match (true) {
            $definition->type === SettingType::Boolean => (bool) $value,
            $value === null => '',
            is_array($value) && in_array($definition->type, [SettingType::List, SettingType::IntegerList], true) => implode(', ', array_map(
                static fn (mixed $item): string => is_scalar($item) ? (string) $item : '',
                $value,
            )),
            is_array($value) => json_encode($value, self::JSON_FLAGS),
            is_scalar($value) => (string) $value,
            default => '',
        };
    }

    /**
     * Form text back to the input the settings caster checks: comma lists to arrays, JSON text decoded.
     *
     * @throws JsonException
     */
    private function fromForm(SettingDefinition $definition, mixed $input): mixed
    {
        if (! is_string($input)) {
            return $input;
        }

        $input = trim($input);

        if ($input === '') {
            return null;
        }

        return match ($definition->type) {
            SettingType::List, SettingType::IntegerList => array_values(array_filter(
                array_map(trim(...), explode(',', $input)),
                static fn (string $item): bool => $item !== '',
            )),
            SettingType::Json => json_decode($input, true, 32, JSON_THROW_ON_ERROR),
            default => $input,
        };
    }

    private function isEmpty(mixed $value): bool
    {
        return in_array($value, [null, '', []], true) || (is_string($value) && trim($value) === '');
    }

    private function message(string $key, SettingDefinition $definition): string
    {
        return $this->line($key, ['attribute' => $definition->label ?? $definition->key]) ?? $key;
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function line(string $key, array $replace = []): ?string
    {
        $full = 'PlatformPengaturan.'.$key;

        if (! trans()->has($full)) {
            return null;
        }

        $line = __($full, $replace);

        return is_string($line) ? $line : null;
    }
}
