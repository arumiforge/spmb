<?php

declare(strict_types=1);

namespace App\Modules\Situs\Staff\Support;

use App\Modules\Situs\Support\Chrome\FooterLinks;
use App\Platform\Settings\SettingsCatalogue;

/**
 * The footer links as rows of the staff form (D-264) and back to the shape of `site.footer_links` that the public
 * footer reads (FooterLinks). Entries the footer never shows (no name, no usable address) are not offered either.
 *
 * @phpstan-type Row array{label: string, label_en: string, label_ar: string, url: string, active: bool}
 */
final class FooterRows
{
    /**
     * @return list<Row>
     */
    public static function rows(mixed $setting): array
    {
        $rows = [];

        foreach (is_array($setting) ? $setting : [] as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $row = self::row($entry);

            if ($row['label'] !== '' && preg_match(SettingsCatalogue::SITE_LINK_PATTERN, $row['url']) === 1) {
                $rows[] = $row;
            }
        }

        return array_slice($rows, 0, FooterLinks::MAX);
    }

    /**
     * One entry with trimmed texts. An address of a page of the site is kept as the bare page, because that is what
     * the footer links.
     *
     * @param  array<mixed>  $entry
     * @return Row
     */
    public static function row(array $entry): array
    {
        $url = self::text($entry['url'] ?? null);

        return [
            'label' => self::text($entry['label'] ?? null),
            'label_en' => self::text($entry['label_en'] ?? null),
            'label_ar' => self::text($entry['label_ar'] ?? null),
            'url' => FooterLinks::pagePath($url) ?? $url,
            'active' => ($entry['active'] ?? true) !== false,
        ];
    }

    /**
     * @param  list<Row>  $rows
     * @return list<array<string, bool|string>>
     */
    public static function toSetting(array $rows): array
    {
        return array_map(
            static fn (array $row): array => array_filter($row, static fn (bool|string $value): bool => $value !== ''),
            $rows,
        );
    }

    private static function text(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }
}
