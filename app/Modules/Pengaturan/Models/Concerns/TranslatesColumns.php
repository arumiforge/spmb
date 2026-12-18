<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Models\Concerns;

use Illuminate\Database\Eloquent\Model;

/**
 * Translated text in the kept-table style (D-187): `<col>` holds Indonesian, `<col>_en` and `<col>_ar` the other
 * public languages. An empty translation falls back to Indonesian (D-109).
 *
 * @phpstan-require-extends Model
 */
trait TranslatesColumns
{
    /** Languages that have their own column next to the Indonesian one. */
    public const array TRANSLATED_LOCALES = ['en', 'ar'];

    /** `$column` in `$locale` (default: the app locale), falling back to the Indonesian value. */
    public function translated(string $column, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();
        $base = $this->getAttribute($column);
        $base = is_string($base) ? $base : null;

        if (! in_array($locale, self::TRANSLATED_LOCALES, true)) {
            return $base;
        }

        $value = $this->getAttribute($column.'_'.$locale);

        return is_string($value) && trim($value) !== '' ? $value : $base;
    }
}
