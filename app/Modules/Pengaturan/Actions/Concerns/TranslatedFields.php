<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Actions\Concerns;

/** Rules of a translated text column in the kept-table style (`<col>`, `<col>_en`, `<col>_ar`, D-187). */
final class TranslatedFields
{
    /**
     * @return array<string, list<string>>
     */
    public static function rules(string $column, bool $required, int $max): array
    {
        return [
            $column => [$required ? 'required' : 'nullable', 'string', 'max:'.$max],
            $column.'_en' => ['nullable', 'string', 'max:'.$max],
            $column.'_ar' => ['nullable', 'string', 'max:'.$max],
        ];
    }

    /**
     * The validated values of the column and its translations, empty text as NULL (the Indonesian value is trimmed).
     *
     * @param  array<string, mixed>  $values
     * @return array<string, string|null>
     */
    public static function values(array $values, string $column): array
    {
        $result = [];

        foreach ([$column, $column.'_en', $column.'_ar'] as $key) {
            $value = $values[$key] ?? null;
            $result[$key] = is_string($value) && trim($value) !== '' ? trim($value) : null;
        }

        return $result;
    }
}
