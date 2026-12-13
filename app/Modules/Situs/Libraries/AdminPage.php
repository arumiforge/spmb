<?php

declare(strict_types=1);

namespace Modules\Situs\Libraries;

use App\Libraries\Locales;

/**
 * Shared bits of the Website admin pages in React (overhaul stage 10): breadcrumbs, the translation
 * languages that are switched on (D-109) and the ids of an "urutkan" request.
 */
final class AdminPage
{
    /**
     * Dasbor → Website → $title.
     *
     * @return list<array{label: string, url?: string}>
     */
    public static function breadcrumbs(string $title): array
    {
        return [
            ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
            ['label' => lang('Situs.qaMenuGroup')],
            ['label' => $title],
        ];
    }

    /**
     * Translation languages switched on (en, ar); TranslationInput reads the same.
     *
     * @return list<string>
     */
    public static function locales(): array
    {
        return array_values(array_diff(Locales::enabled(), [Locales::DEFAULT]));
    }

    /**
     * The "<field>_<locale>" values of a row for the switched-on languages ('' when empty).
     *
     * @param array<string, mixed>|null $row
     * @param list<string>              $fields
     *
     * @return array<string, string>
     */
    public static function translations(?array $row, array $fields): array
    {
        $values = [];

        foreach (self::locales() as $locale) {
            foreach ($fields as $field) {
                $values[$field . '_' . $locale] = (string) ($row[$field . '_' . $locale] ?? '');
            }
        }

        return $values;
    }

    /**
     * The posted `ids` of a new order when they are exactly $current in some order (each once), else null.
     *
     * @param list<int|string> $current ids of the list as stored now
     *
     * @return list<int|string>|null in the posted order, typed like $current
     */
    public static function order(mixed $posted, array $current): ?array
    {
        if (! is_array($posted) || ! array_is_list($posted) || count($posted) !== count($current)) {
            return null;
        }

        $byKey = [];

        foreach ($current as $id) {
            $byKey[(string) $id] = $id;
        }

        $order = [];

        foreach ($posted as $id) {
            if (! is_scalar($id) || ! array_key_exists((string) $id, $byKey) || array_key_exists((string) $id, $order)) {
                return null;
            }

            $order[(string) $id] = $byKey[(string) $id];
        }

        return array_values($order);
    }
}
