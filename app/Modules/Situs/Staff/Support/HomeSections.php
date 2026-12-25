<?php

declare(strict_types=1);

namespace App\Modules\Situs\Staff\Support;

use App\Modules\Situs\Data\BerandaSectionData;

/**
 * The home page sections as rows of the staff form (D-264): what the public page reads from `site.home_sections`
 * (BerandaSectionData), in the same order, followed by the standard sections the setting leaves out as hidden rows,
 * so staff can always switch them on again. toSetting() writes the rows back in the shape the public page reads.
 *
 * @phpstan-type Row array{type: string, enabled: bool, title: array{id: string, en: string, ar: string}, body: array{id: string, en: string, ar: string}}
 */
final class HomeSections
{
    /**
     * @return list<Row>
     */
    public static function rows(mixed $setting): array
    {
        $rows = [];

        foreach (is_array($setting) ? array_slice(array_values($setting), 0, BerandaSectionData::MAX) : [] as $entry) {
            $row = self::row(is_string($entry) ? ['type' => $entry] : $entry);

            if ($row !== null && ($row['type'] === 'text' || ! in_array($row['type'], array_column($rows, 'type'), true))) {
                $rows[] = $row;
            }
        }

        if ($rows === []) {
            return self::standard();
        }

        foreach (array_diff(BerandaSectionData::DEFAULTS, array_column($rows, 'type')) as $type) {
            if (count($rows) < BerandaSectionData::MAX) {
                $rows[] = [...self::plain($type), 'enabled' => false];
            }
        }

        return $rows;
    }

    /**
     * The layout every school starts with.
     *
     * @return list<Row>
     */
    public static function standard(): array
    {
        return array_map(self::plain(...), BerandaSectionData::DEFAULTS);
    }

    /**
     * The value of `site.home_sections` for checked rows; empty (nothing stored) for the standard layout.
     *
     * @param  list<Row>  $rows
     * @return list<array<string, mixed>>
     */
    public static function toSetting(array $rows): array
    {
        if ($rows === self::standard()) {
            return [];
        }

        return array_map(static fn (array $row): array => array_filter([
            'type' => $row['type'],
            'enabled' => $row['enabled'],
            'title' => array_filter($row['title'], static fn (string $text): bool => $text !== ''),
            'body' => $row['type'] === 'text' ? array_filter($row['body'], static fn (string $text): bool => $text !== '') : [],
        ], static fn (mixed $value): bool => $value !== []), $rows);
    }

    /**
     * @return Row|null
     */
    private static function row(mixed $entry): ?array
    {
        $type = is_array($entry) ? ($entry['type'] ?? null) : null;

        if (! is_array($entry) || ! is_string($type) || ! in_array($type, BerandaSectionData::TYPES, true)) {
            return null;
        }

        $body = Texts::clean($type === 'text' ? ($entry['body'] ?? null) : null);

        if ($type === 'text' && $body['id'] === '') {
            return null;
        }

        return [
            'type' => $type,
            'enabled' => ($entry['enabled'] ?? true) !== false,
            'title' => Texts::clean($entry['title'] ?? null),
            'body' => $body,
        ];
    }

    /**
     * @return Row
     */
    private static function plain(string $type): array
    {
        return ['type' => $type, 'enabled' => true, 'title' => Texts::clean(null), 'body' => Texts::clean(null)];
    }
}
