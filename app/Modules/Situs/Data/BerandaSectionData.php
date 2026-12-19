<?php

declare(strict_types=1);

namespace App\Modules\Situs\Data;

use App\Support\Casts\Translations;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One section of the home page below the hero, in the order of the setting `site.home_sections` (D-235). `title`
 * overrides the standard heading; `body` is plain text (only `text` sections have one).
 *
 * Shape of the setting (JSON list, read defensively by fromSetting()):
 *
 *     [ "waves",
 *       { "type": "dates", "enabled": true, "title": { "id": "Tanggal penting", "en": "Key dates" } },
 *       { "type": "text", "title": { "id": "Tentang kami" }, "body": { "id": "…", "ar": "…" } } ]
 *
 * An entry is a type name or an object with `type`, optional `enabled` (false hides it) and `title`, and for `text`
 * a `body` (both a string or `{id, en?, ar?}`; empty translations fall back to Indonesian). Types: `waves`, `dates`,
 * `steps`, `photos`, `text`. Unknown types, broken entries, a `text` without an Indonesian body and repeats of the
 * other types are ignored; at most MAX entries are read. With no usable entry the page shows DEFAULTS.
 */
#[TypeScript]
final class BerandaSectionData extends Data
{
    /** @var list<string> */
    public const array TYPES = ['waves', 'dates', 'steps', 'photos', 'text'];

    /** @var list<string> */
    public const array DEFAULTS = ['waves', 'dates', 'steps', 'photos'];

    public const int MAX = 12;

    public function __construct(
        #[LiteralTypeScriptType("'waves' | 'dates' | 'steps' | 'photos' | 'text'")]
        public string $type,
        public ?string $title = null,
        public ?string $body = null,
    ) {}

    /**
     * The sections of a stored `site.home_sections` value in `$locale`.
     *
     * @return list<self>
     */
    public static function fromSetting(mixed $value, string $locale): array
    {
        $sections = [];
        $seen = [];
        $recognised = false;

        foreach (is_array($value) ? array_slice(array_values($value), 0, self::MAX) : [] as $entry) {
            $entry = is_string($entry) ? ['type' => $entry] : $entry;
            $type = is_array($entry) ? ($entry['type'] ?? null) : null;

            if (! is_array($entry) || ! is_string($type) || ! in_array($type, self::TYPES, true)) {
                continue;
            }

            $body = $type === 'text' ? self::text($entry['body'] ?? null, $locale) : null;

            if (($type !== 'text' && in_array($type, $seen, true)) || ($type === 'text' && $body === null)) {
                continue;
            }

            $recognised = true;
            $seen[] = $type;

            if (($entry['enabled'] ?? true) === false) {
                continue;
            }

            $sections[] = new self(type: $type, title: self::text($entry['title'] ?? null, $locale), body: $body);
        }

        return $recognised ? $sections : array_map(static fn (string $type): self => new self($type), self::DEFAULTS);
    }

    /** A plain or translated text in `$locale`, Indonesian when not translated; null when empty. */
    private static function text(mixed $value, string $locale): ?string
    {
        if (is_array($value)) {
            $texts = array_filter(
                array_intersect_key($value, array_flip(['id', 'en', 'ar'])),
                static fn (mixed $text): bool => is_string($text) && trim($text) !== '',
            );

            $value = isset($texts['id']) && is_string($texts['id'])
                ? Translations::in(['id' => $texts['id'], 'en' => self::string($texts['en'] ?? null), 'ar' => self::string($texts['ar'] ?? null)], $locale)
                : null;
        }

        return self::string($value);
    }

    private static function string(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
