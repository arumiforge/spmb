<?php

declare(strict_types=1);

namespace App\Modules\Situs\Staff\Support;

/** A text in three languages, as the staff forms send it: a translation needs the Indonesian text first (D-109). */
final class Texts
{
    /**
     * Validation rules of one text.
     *
     * @param  string  $name  form field holding `{ id, en, ar }`, also inside a list (`sections.*.title`)
     * @param  list<string>  $indonesian  extra rules of the Indonesian text
     * @return array<string, list<string>>
     */
    public static function rules(string $name, int $max, array $indonesian = []): array
    {
        return [
            $name => ['nullable', 'array:id,en,ar'],
            $name.'.id' => [...$indonesian, 'required_with:'.$name.'.en,'.$name.'.ar', 'nullable', 'string', 'max:'.$max],
            $name.'.en' => ['nullable', 'string', 'max:'.$max],
            $name.'.ar' => ['nullable', 'string', 'max:'.$max],
        ];
    }

    /**
     * One text per language, trimmed; a plain string is Indonesian, translations without Indonesian do not count.
     *
     * @return array{id: string, en: string, ar: string}
     */
    public static function clean(mixed $value): array
    {
        $texts = is_array($value) ? $value : ['id' => $value];
        $text = static fn (string $locale): string => is_string($texts[$locale] ?? null) ? trim($texts[$locale]) : '';

        return $text('id') === ''
            ? ['id' => '', 'en' => '', 'ar' => '']
            : ['id' => $text('id'), 'en' => $text('en'), 'ar' => $text('ar')];
    }
}
