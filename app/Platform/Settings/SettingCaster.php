<?php

declare(strict_types=1);

namespace App\Platform\Settings;

use App\Platform\Settings\Contracts\SettingDefinition;
use App\Platform\Settings\Contracts\SettingType;
use App\Platform\Settings\Exceptions\InvalidEnvironmentSetting;
use App\Support\Casts\Translations;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use JsonException;

/**
 * Validates and casts setting values per SettingType.
 *
 * Three forms of a value:
 * - input: what a screen, preset or command passes to `set()`;
 * - stored: the JSON-friendly form written to the `value` jsonb column (dates as ISO strings, translated text as
 *   {id, en?, ar?}); also what SettingChanged carries;
 * - typed: what `get()` returns (Date/DateTime as CarbonImmutable, everything else as stored).
 *
 * Validation messages are plain Indonesian and name the setting by its label.
 */
final readonly class SettingCaster
{
    private const string PHONE_PATTERN = '/^\+?[0-9][0-9 \-]{5,19}$/';

    private const string COLOR_PATTERN = '/^#[0-9a-f]{6}$/';

    public function __construct(private ValidationFactory $validation) {}

    /**
     * Validates an input value and returns its stored form. Null (or an empty string) is accepted only when the
     * catalogue default is null; use `forget()` to go back to a non-empty default.
     *
     * @throws ValidationException with the error under the setting's key
     */
    public function validate(SettingDefinition $definition, mixed $input): mixed
    {
        $value = $this->normalise($definition, $input);

        if ($value === null) {
            if ($definition->default === null) {
                return null;
            }

            throw ValidationException::withMessages([
                $definition->key => $this->attribute($definition).' wajib diisi.',
            ]);
        }

        $validator = $this->validation->make(
            ['value' => $value],
            $this->rules($definition),
            $this->messages($definition),
            [
                'value' => $this->attribute($definition),
                'value.*' => $this->attribute($definition),
                'value.id' => $this->attribute($definition),
                'value.en' => $this->attribute($definition),
                'value.ar' => $this->attribute($definition),
            ],
        );

        if ($validator->fails()) {
            throw ValidationException::withMessages([$definition->key => $validator->errors()->all()]);
        }

        return $this->toStored($definition, $value);
    }

    /**
     * Stored form (or a catalogue default) to the typed value `get()` returns.
     */
    public function cast(SettingDefinition $definition, mixed $stored): mixed
    {
        if ($stored === null) {
            return null;
        }

        return match ($definition->type) {
            SettingType::Integer => is_numeric($stored) ? (int) $stored : null,
            SettingType::Boolean => (bool) $stored,
            SettingType::Date => is_string($stored) ? CarbonImmutable::createFromFormat('!Y-m-d', $stored) ?: null : null,
            SettingType::DateTime => is_string($stored) ? CarbonImmutable::parse($stored) : null,
            SettingType::IntegerList => is_array($stored) ? array_values(array_map($this->integer(...), $stored)) : [],
            SettingType::List => is_array($stored) ? array_values(array_map(strval(...), array_filter($stored, is_scalar(...)))) : [],
            SettingType::Json => is_array($stored) ? $stored : null,
            SettingType::Translated => is_array($stored) ? Translations::normalise($stored) : null,
            default => is_scalar($stored) ? (string) $stored : null,
        };
    }

    /**
     * Stored form of a value read from an environment variable (strings, or bool/null after Laravel's `env()`
     * conversion). Lists are comma separated; JSON is decoded.
     *
     * @throws InvalidEnvironmentSetting
     */
    public function fromEnvironment(SettingDefinition $definition, string $variable, mixed $raw): mixed
    {
        $value = $raw;

        if (is_string($raw)) {
            $value = match ($definition->type) {
                SettingType::List, SettingType::IntegerList => array_values(array_filter(
                    array_map(trim(...), explode(',', $raw)),
                    static fn (string $item): bool => $item !== '',
                )),
                SettingType::Json => $this->decodeJson($definition, $variable, $raw),
                default => $raw,
            };
        }

        try {
            return $this->validate($definition, $value);
        } catch (ValidationException $exception) {
            throw InvalidEnvironmentSetting::for($variable, $definition->key, implode(' ', $exception->validator->errors()->all()));
        }
    }

    private function normalise(SettingDefinition $definition, mixed $input): mixed
    {
        if (is_string($input)) {
            $input = trim($input);

            if ($input === '') {
                return null;
            }
        }

        if ($input === null) {
            return null;
        }

        return match ($definition->type) {
            SettingType::Boolean => $this->normaliseBoolean($input),
            SettingType::Color => is_string($input) ? strtolower($input) : $input,
            SettingType::Date => $input instanceof DateTimeInterface ? $input->format('Y-m-d') : $input,
            SettingType::DateTime => $input instanceof DateTimeInterface ? CarbonImmutable::instance($input)->utc()->toIso8601ZuluString() : $input,
            SettingType::Time => $input instanceof DateTimeInterface ? $input->format('H:i') : $input,
            SettingType::Translated => is_string($input) ? ['id' => $input] : $input,
            SettingType::List, SettingType::IntegerList => is_array($input) && array_is_list($input) ? array_map(
                static fn (mixed $item): mixed => is_string($item) ? trim($item) : $item,
                $input,
            ) : $input,
            default => $input,
        };
    }

    private function normaliseBoolean(mixed $input): mixed
    {
        if (is_bool($input)) {
            return $input;
        }

        if (is_int($input) || is_string($input)) {
            return filter_var($input, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $input;
        }

        return $input;
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function rules(SettingDefinition $definition): array
    {
        $extra = is_string($definition->rules) ? explode('|', $definition->rules) : ($definition->rules ?? []);
        $choices = $definition->choices;

        $rules = match ($definition->type) {
            SettingType::String => ['value' => ['string', 'max:255']],
            SettingType::Text => ['value' => ['string', 'max:10000']],
            SettingType::Secret => ['value' => ['string', 'max:4096']],
            SettingType::Integer => ['value' => ['integer', 'min:-2147483648', 'max:2147483647']],
            SettingType::Boolean => ['value' => ['boolean']],
            SettingType::Date => ['value' => ['string', 'date_format:Y-m-d']],
            SettingType::DateTime => ['value' => ['string', 'date']],
            SettingType::Time => ['value' => ['string', 'date_format:H:i']],
            SettingType::Email => ['value' => ['string', 'max:255', 'email']],
            SettingType::Url => ['value' => ['string', 'max:2048', 'url:http,https']],
            SettingType::Phone => ['value' => ['string', 'regex:'.self::PHONE_PATTERN]],
            SettingType::Color => ['value' => ['string', 'regex:'.self::COLOR_PATTERN]],
            SettingType::Choice => ['value' => ['string', Rule::in($choices)]],
            SettingType::List => [
                'value' => ['array', 'list'],
                'value.*' => $choices === [] ? ['string', 'max:255'] : ['string', Rule::in($choices)],
            ],
            SettingType::IntegerList => [
                'value' => ['array', 'list'],
                'value.*' => ['integer', 'min:-2147483648', 'max:2147483647'],
            ],
            SettingType::Json => ['value' => ['array']],
            SettingType::Translated => [
                'value' => ['array'],
                'value.id' => ['required', 'string', 'max:10000'],
                'value.en' => ['nullable', 'string', 'max:10000'],
                'value.ar' => ['nullable', 'string', 'max:10000'],
            ],
        };

        $rules['value'] = [...$rules['value'], ...$extra];

        return $rules;
    }

    /**
     * Messages for size rules (min, max) are keyed by the value's kind, as Laravel expects.
     *
     * @return array<string, string|array<string, string>>
     */
    private function messages(SettingDefinition $definition): array
    {
        $typeMessage = match ($definition->type) {
            SettingType::Integer, SettingType::IntegerList => ':attribute harus berupa angka bulat.',
            SettingType::Boolean => ':attribute harus berupa pilihan ya atau tidak.',
            SettingType::Date => ':attribute harus berupa tanggal yang benar.',
            SettingType::DateTime => ':attribute harus berupa tanggal dan jam yang benar.',
            SettingType::Time => ':attribute harus berupa jam yang benar, contoh 07:30.',
            SettingType::Email => ':attribute harus berupa alamat email yang benar, contoh nama@contoh.id.',
            SettingType::Url => ':attribute harus berupa alamat web lengkap yang diawali https://.',
            SettingType::Phone => ':attribute harus berupa nomor telepon yang benar, contoh 081234567890.',
            SettingType::Color => ':attribute harus berupa kode warna, contoh #2563eb.',
            SettingType::List, SettingType::Json => ':attribute harus berupa daftar.',
            SettingType::Translated => ':attribute harus berupa teks.',
            default => ':attribute harus berupa teks.',
        };

        return [
            'string' => ':attribute harus berupa teks.',
            'value.integer' => $typeMessage,
            'value.*.integer' => $typeMessage,
            'value.boolean' => $typeMessage,
            'value.date' => $typeMessage,
            'value.date_format' => $typeMessage,
            'value.email' => $typeMessage,
            'value.url' => $typeMessage,
            'value.regex' => $definition->type === SettingType::String ? ':attribute tidak sesuai format.' : $typeMessage,
            'value.array' => $typeMessage,
            'value.list' => $typeMessage,
            'in' => 'Pilihan :attribute tidak tersedia.',
            'required' => 'Teks bahasa Indonesia untuk :attribute wajib diisi.',
            'max' => [
                'string' => ':attribute paling banyak :max karakter.',
                'numeric' => ':attribute paling besar :max.',
                'array' => ':attribute paling banyak :max isian.',
            ],
            'min' => [
                'string' => ':attribute paling sedikit :min karakter.',
                'numeric' => ':attribute paling kecil :min.',
                'array' => ':attribute paling sedikit :min isian.',
            ],
        ];
    }

    /**
     * Whole number of a value that already passed the `integer` rule.
     */
    private function integer(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }

    private function attribute(SettingDefinition $definition): string
    {
        return $definition->label ?? $definition->key;
    }

    private function toStored(SettingDefinition $definition, mixed $value): mixed
    {
        return match ($definition->type) {
            SettingType::Integer => $this->integer($value),
            SettingType::Boolean => (bool) $value,
            SettingType::IntegerList => is_array($value) ? array_values(array_map($this->integer(...), $value)) : [],
            SettingType::DateTime => is_string($value) ? CarbonImmutable::parse($value)->utc()->toIso8601ZuluString() : null,
            SettingType::Translated => is_array($value) ? Translations::normalise($value) : null,
            default => $value,
        };
    }

    /**
     * @return array<mixed>
     *
     * @throws InvalidEnvironmentSetting
     */
    private function decodeJson(SettingDefinition $definition, string $variable, string $raw): array
    {
        try {
            $decoded = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw InvalidEnvironmentSetting::for($variable, $definition->key, $exception->getMessage());
        }

        return is_array($decoded) ? $decoded : [];
    }
}
