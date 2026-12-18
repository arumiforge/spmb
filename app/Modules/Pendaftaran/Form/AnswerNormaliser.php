<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Form;

use App\Modules\Pengaturan\Enums\FieldType;

/**
 * Cleans what the applicant typed before it is checked and stored: names and texts trimmed with single spaces, NIK,
 * NISN, family card and other digit fields without dots, dashes or spaces, phone numbers as `08…` (from `+62 8…`,
 * `62 8…` or `0812-…`), the email in lower case, yes/no as a boolean, numbers as integers. Empty values become null.
 * Values that cannot be read stay as they are, so the rules can name the problem.
 */
final class AnswerNormaliser
{
    /**
     * Only the keys of `$fields` (and their companions) are kept.
     *
     * @param  list<FormField>  $fields
     * @param  array<array-key, mixed>  $input
     * @return array<string, mixed>
     */
    public static function normalise(array $fields, array $input): array
    {
        $out = [];

        foreach ($fields as $field) {
            if (array_key_exists($field->key, $input)) {
                $out[$field->key] = self::value($field->type, $input[$field->key]);
            }

            foreach ($field->companions() as $companion) {
                if (array_key_exists($companion, $input)) {
                    $out[$companion] = self::companion($companion, $input[$companion]);
                }
            }
        }

        return $out;
    }

    public static function value(FieldType $type, mixed $value): mixed
    {
        if (is_string($value)) {
            // Long text keeps its line breaks; every other answer is one line with single spaces.
            $value = $type === FieldType::LongText
                ? trim(str_replace(["\r\n", "\r"], "\n", $value))
                : trim((string) preg_replace('/\s+/u', ' ', $value));
        }

        if ($value === '' || $value === null) {
            return null;
        }

        if (! is_scalar($value)) {
            return $value;
        }

        return match ($type) {
            FieldType::Digits => self::digits((string) $value),
            FieldType::Phone => self::phone((string) $value),
            FieldType::Email => mb_strtolower((string) $value),
            FieldType::Number, FieldType::Year, FieldType::ClassChoice => self::integer($value),
            FieldType::YesNo => self::boolean($value),
            FieldType::LongText => is_string($value) ? $value : (string) $value,
            default => is_bool($value) ? $value : (string) $value,
        };
    }

    /** `+62 812-3456-7890` → `081234567890`; anything else keeps only its digits. */
    public static function phone(string $value): string
    {
        $digits = self::digits($value);

        if (str_starts_with($digits, '62')) {
            return '0'.substr($digits, 2);
        }

        return $digits;
    }

    public static function digits(string $value): string
    {
        return preg_replace('/[\s.\-\/()+]/u', '', $value) ?? $value;
    }

    private static function companion(string $key, mixed $value): mixed
    {
        if (is_string($value)) {
            $value = trim($value);
        }

        if ($value === '' || $value === null) {
            return null;
        }

        return match ($key) {
            'origin_school_reference_id' => self::integer($value),
            'origin_school_npsn' => is_scalar($value) ? self::digits((string) $value) : $value,
            default => $value,
        };
    }

    private static function integer(mixed $value): mixed
    {
        if (is_int($value)) {
            return $value;
        }

        return is_string($value) && preg_match('/^-?[0-9]{1,10}$/', $value) === 1 ? (int) $value : $value;
    }

    private static function boolean(mixed $value): mixed
    {
        $bool = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        return $bool ?? (in_array($value, ['ya', 'Ya'], true) ? true : (in_array($value, ['tidak', 'Tidak'], true) ? false : $value));
    }
}
