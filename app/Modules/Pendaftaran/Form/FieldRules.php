<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Form;

use App\Modules\Pendaftaran\Enums\OriginSchoolType;
use App\Modules\Pengaturan\Enums\FieldType;
use App\Modules\Referensi\Models\ReferenceSchool;
use App\Modules\Referensi\Models\Region;
use Closure;
use Illuminate\Validation\Rule;

/**
 * Server rules of one public form field (D-228), from the field type and the catalogue hints. Values are normalised
 * first (AnswerNormaliser), so digits arrive as digits and phone numbers as `08…`. A field shown only when a yes/no
 * answer is "yes" (`visible_if`) is excluded otherwise. In a partial check (autosave) nothing is required.
 */
final class FieldRules
{
    /** Indonesian mobile number after normalisation (as on the previous system: 08 and 8 to 13 more digits). */
    public const string PHONE_PATTERN = '/^08[0-9]{7,12}$/';

    /** A `regions.code`: 2, 5, 8 or 13 characters of digits and dots. */
    public const string REGION_CODE_PATTERN = '/^[0-9]{2}(\.[0-9]{2}(\.[0-9]{2}(\.[0-9]{4})?)?)?$/';

    /**
     * @param  list<int>  $classTypeIds  classes an applicant may choose now
     * @return array<string, list<mixed>> rules for the field key and its companions
     */
    public static function for(FormField $field, bool $partial, array $classTypeIds = []): array
    {
        $presence = [];

        if ($field->visibleIf !== null) {
            $presence[] = 'exclude_unless:'.$field->visibleIf['field'].','.($field->visibleIf['equals'] ? 'true' : 'false');
        }

        $presence[] = $field->isRequired() && ! $partial ? 'required' : 'nullable';

        $rules = [$field->key => [...$presence, ...self::typeRules($field, $classTypeIds)]];

        foreach (self::companionRules($field) as $key => $companion) {
            $rules[$key] = [...array_slice($presence, 0, -1), 'nullable', ...$companion];
        }

        return $rules;
    }

    /**
     * @param  list<int>  $classTypeIds
     * @return list<mixed>
     */
    private static function typeRules(FormField $field, array $classTypeIds): array
    {
        $hints = $field->hints;
        $max = is_int($hints['max'] ?? null) ? $hints['max'] : null;

        return match ($field->type) {
            FieldType::Text, FieldType::Region, FieldType::School => ['string', 'max:'.($max ?? 255)],
            FieldType::LongText => ['string', 'max:'.($max ?? 2000)],
            FieldType::Number => is_array($hints['between'] ?? null) && count($hints['between']) === 2
                ? ['integer', 'between:'.self::int($hints['between'][0]).','.self::int($hints['between'][1])]
                : ['integer', 'between:-1000000000,1000000000'],
            FieldType::Digits => match (true) {
                is_int($hints['digits'] ?? null) => ['string', 'digits:'.$hints['digits']],
                is_int($hints['max_digits'] ?? null) => ['string', 'digits_between:1,'.$hints['max_digits']],
                default => ['string', 'regex:/^[0-9]{1,30}$/'],
            },
            FieldType::Phone => ['string', 'regex:'.self::PHONE_PATTERN],
            FieldType::Email => ['string', 'email', 'max:'.($max ?? 100)],
            FieldType::Date => ($hints['past_date'] ?? false) === true
                ? ['date_format:Y-m-d', 'after:1900-01-01', 'before:today']
                : ['date_format:Y-m-d', 'after:1900-01-01', 'before:2200-01-01'],
            FieldType::Year => ['integer', 'between:'.(now()->year - 30).','.(now()->year + 2)],
            FieldType::Choice => ['string', Rule::in($field->choiceValues())],
            FieldType::YesNo => ['boolean'],
            FieldType::ClassChoice => ['integer', Rule::in($classTypeIds)],
        };
    }

    /**
     * @return array<string, list<mixed>>
     */
    private static function companionRules(FormField $field): array
    {
        return match ($field->type) {
            FieldType::Region => [$field->key.'_code' => ['string', 'regex:'.self::REGION_CODE_PATTERN, self::regionExists()]],
            FieldType::School => [
                'origin_school_reference_id' => ['integer', 'min:1', self::referenceSchoolExists()],
                'origin_school_npsn' => ['string', 'digits:8'],
                'origin_school_type' => ['string', Rule::enum(OriginSchoolType::class)],
            ],
            default => [],
        };
    }

    private static function regionExists(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            if (is_string($value) && ! Region::query()->whereKey($value)->exists()) {
                $fail(self::message('Pendaftaran.validation.region'));
            }
        };
    }

    private static function referenceSchoolExists(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            if (is_numeric($value) && ! ReferenceSchool::query()->whereKey((int) $value)->exists()) {
                $fail(self::message('Pendaftaran.validation.school'));
            }
        };
    }

    private static function int(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }

    /** Text of a validation message, in the language the form is being checked in. */
    private static function message(string $key): string
    {
        $text = trans($key);

        return is_string($text) ? $text : $key;
    }
}
