<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Actions\Concerns;

use Illuminate\Support\Facades\Validator as ValidatorFactory;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

/**
 * Validation shared by the Pengaturan save actions: the action's rules() with friendly messages and field names
 * (`PengaturanData.rule.*`, `PengaturanData.field.*`) plus checks across rows that run once the rules pass.
 */
trait ValidatesInput
{
    /**
     * Messages per rule for every field, plus the action's own (`<field>.<rule>`).
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        /** @var array<string, string> $rules */
        $rules = (array) __('PengaturanData.rule');

        // Rule objects such as Rule::enum() look up `<field>.enum`, not the plain rule name.
        return [...$rules, '*.enum' => $rules['enum'] ?? '', ...$this->ownMessages()];
    }

    /**
     * Field names used in the messages.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        /** @var array<string, string> $fields */
        $fields = (array) __('PengaturanData.field');

        return $fields;
    }

    /**
     * Messages of this action only.
     *
     * @return array<string, string>
     */
    protected function ownMessages(): array
    {
        return [];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $rules
     * @param  (callable(Validator, array<string, mixed>): void)|null  $after  checks across rows, run when the rules pass
     * @return array<string, mixed> the validated values
     *
     * @throws ValidationException
     */
    protected function validateInput(array $data, array $rules, ?callable $after = null): array
    {
        $validator = ValidatorFactory::make($data, $rules, $this->messages(), $this->attributes());

        if ($after !== null) {
            $validator->after(static function (Validator $validator) use ($after): void {
                if ($validator->errors()->isEmpty()) {
                    /** @var array<string, mixed> $values */
                    $values = $validator->getData();
                    $after($validator, $values);
                }
            });
        }

        /** @var array<string, mixed> $validated */
        $validated = $validator->validate();

        return $validated;
    }

    /**
     * A translated message of `PengaturanData.<key>`.
     *
     * @param  array<string, int|string>  $replace
     */
    protected static function text(string $key, array $replace = []): string
    {
        return (string) __('PengaturanData.'.$key, $replace);
    }

    /** A validated whole-number field (checked by `integer` before) as int; `$default` when empty. */
    protected static function int(mixed $value, int $default = 0): int
    {
        return is_numeric($value) ? (int) $value : $default;
    }

    /** A validated whole-number field as int, or null when empty. */
    protected static function intOrNull(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }
}
