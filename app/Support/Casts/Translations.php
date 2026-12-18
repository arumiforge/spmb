<?php

declare(strict_types=1);

namespace App\Support\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use JsonException;

/**
 * Translated text in new tables (D-187): one `jsonb` column holding {"id": …, "en": …, "ar": …}. Indonesian is
 * required; English and Arabic fall back to Indonesian when read through Translations::in().
 * Tables kept from the previous system keep `<col>`, `<col>_en`, `<col>_ar` columns instead.
 *
 * @implements CastsAttributes<array{id: string, en?: string|null, ar?: string|null}|null, array<string, string|null>|string|null>
 */
final class Translations implements CastsAttributes
{
    public const array LOCALES = ['id', 'en', 'ar'];

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{id: string, en?: string|null, ar?: string|null}|null
     *
     * @throws JsonException
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        if ($value === null) {
            return null;
        }

        $decoded = is_string($value) ? json_decode($value, true, 4, JSON_THROW_ON_ERROR) : $value;

        return is_array($decoded) ? self::normalise($decoded) : null;
    }

    /**
     * A plain string is stored as the Indonesian text.
     *
     * @param  array<string, mixed>  $attributes
     *
     * @throws JsonException
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            $value = ['id' => $value];
        }

        if (! is_array($value)) {
            throw new InvalidArgumentException("Translated attribute [{$key}] must be a string or an array.");
        }

        return json_encode(self::normalise($value), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    /**
     * @param  array<mixed>  $value
     * @return array{id: string, en?: string|null, ar?: string|null}
     */
    public static function normalise(array $value): array
    {
        $id = $value['id'] ?? null;

        if (! is_string($id) || $id === '') {
            throw new InvalidArgumentException('Translated text needs an Indonesian ("id") value.');
        }

        $result = ['id' => $id];

        foreach (['en', 'ar'] as $locale) {
            $text = $value[$locale] ?? null;

            if (is_string($text) && $text !== '') {
                $result[$locale] = $text;
            }
        }

        return $result;
    }

    /**
     * Text in the given locale, falling back to Indonesian.
     *
     * @param  array{id: string, en?: string|null, ar?: string|null}|null  $value
     */
    public static function in(?array $value, string $locale): ?string
    {
        if ($value === null) {
            return null;
        }

        $text = $value[$locale] ?? null;

        return is_string($text) && $text !== '' ? $text : $value['id'];
    }
}
