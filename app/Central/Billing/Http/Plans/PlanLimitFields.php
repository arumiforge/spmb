<?php

declare(strict_types=1);

namespace App\Central\Billing\Http\Plans;

use App\Platform\Modules\ModuleRegistry;
use App\Platform\Plans\Models\Plan;
use App\Platform\Plans\Models\PlanLimit;
use App\Platform\Plans\PlanLimitKey;
use App\Platform\Plans\PlanLimitKind;

/**
 * The plan limits of rewrite plan §5.2 as form fields of the "Paket" pages. Field names are the keys without the
 * `plan.` prefix (dots would split them in validation). A count is a whole number or `null` (no limit); a list is
 * the allowed codes or `null` (all, also those added later); a flag is on or off. A plan stores a row for every key,
 * so what the form shows is what applies.
 */
final readonly class PlanLimitFields
{
    /** Public languages of D-109. */
    private const array LANGUAGES = ['id' => 'Indonesia', 'en' => 'Inggris', 'ar' => 'Arab'];

    public function __construct(private ModuleRegistry $modules) {}

    public static function field(PlanLimitKey $key): string
    {
        return substr($key->value, strlen('plan.'));
    }

    /**
     * Field descriptions for the form: key, kind, default and (for lists) the options.
     *
     * @return list<array{key: string, kind: string, default: mixed, options: list<array{value: string, label: string}>}>
     */
    public function describe(): array
    {
        return array_map(fn (PlanLimitKey $key): array => [
            'key' => self::field($key),
            'kind' => strtolower($key->kind()->name),
            'default' => $key->default(),
            'options' => array_map(
                static fn (string $value, string $label): array => ['value' => $value, 'label' => $label],
                array_keys($this->options($key)),
                array_values($this->options($key)),
            ),
        ], PlanLimitKey::cases());
    }

    /**
     * Allowed codes of a list limit: code => label.
     *
     * @return array<string, string>
     */
    public function options(PlanLimitKey $key): array
    {
        return match ($key) {
            PlanLimitKey::Modules => array_combine(
                $this->modules->switchable(),
                array_map($this->modules->label(...), $this->modules->switchable()),
            ),
            PlanLimitKey::PdfEngines => array_combine(self::strings($key->default()), self::strings($key->default())),
            PlanLimitKey::Languages => self::LANGUAGES,
            default => [],
        };
    }

    /**
     * The plan's values by field name (a key without a row shows its default).
     *
     * @return array<string, mixed>
     */
    public static function values(?Plan $plan): array
    {
        $stored = [];

        if ($plan instanceof Plan) {
            $plan->loadMissing('limits');
            $plan->limits->each(static function (PlanLimit $limit) use (&$stored): void {
                $stored[$limit->key->value] = $limit->value;
            });
        }

        $values = [];

        foreach (PlanLimitKey::cases() as $key) {
            $values[self::field($key)] = array_key_exists($key->value, $stored) ? $stored[$key->value] : $key->default();
        }

        return $values;
    }

    /**
     * Validation rules for `limits.*`.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = ['limits' => ['required', 'array']];

        foreach (PlanLimitKey::cases() as $key) {
            $field = 'limits.'.self::field($key);
            $rules += match ($key->kind()) {
                PlanLimitKind::Count => [$field => ['present', 'nullable', 'integer', 'min:0', 'max:2000000000']],
                PlanLimitKind::Flag => [$field => ['required', 'boolean']],
                PlanLimitKind::List => [
                    $field => ['present', 'nullable', 'array', 'min:1'],
                    $field.'.*' => ['string', 'distinct', 'in:'.implode(',', array_keys($this->options($key)))],
                ],
            };
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [];

        foreach (PlanLimitKey::cases() as $key) {
            $field = 'limits.'.self::field($key);

            foreach (match ($key->kind()) {
                PlanLimitKind::Count => ['present', 'integer', 'min', 'max'],
                PlanLimitKind::Flag => ['required', 'boolean'],
                PlanLimitKind::List => ['present', 'array'],
            } as $rule) {
                $messages[$field.'.'.$rule] = PlanCopy::get($key->kind() === PlanLimitKind::Count ? 'validation.limitNumber' : 'validation.limitChoice');
            }

            if ($key->kind() === PlanLimitKind::List) {
                $messages[$field.'.min'] = PlanCopy::get('validation.limitListEmpty');
                $messages[$field.'.*.in'] = PlanCopy::get('validation.limitChoice');
                $messages[$field.'.*.string'] = PlanCopy::get('validation.limitChoice');
                $messages[$field.'.*.distinct'] = PlanCopy::get('validation.limitChoice');
            }
        }

        return $messages;
    }

    /**
     * Normalises validated input to the stored values, keyed by PlanLimitKey value.
     *
     * @param  array<array-key, mixed>  $input  validated `limits` input, keyed by field name
     * @return array<string, mixed>
     */
    public static function normalise(array $input): array
    {
        $values = [];

        foreach (PlanLimitKey::cases() as $key) {
            $value = $input[self::field($key)] ?? null;
            $values[$key->value] = match ($key->kind()) {
                PlanLimitKind::Count => is_numeric($value) ? (int) $value : null,
                PlanLimitKind::Flag => (bool) $value,
                PlanLimitKind::List => is_array($value) ? self::strings($value) : null,
            };
        }

        return $values;
    }

    /**
     * The string values of a list (codes), in order; anything else is dropped.
     *
     * @return list<string>
     */
    private static function strings(mixed $value): array
    {
        $strings = [];

        foreach (is_array($value) ? $value : [] as $item) {
            if (is_string($item)) {
                $strings[] = $item;
            }
        }

        return $strings;
    }
}
