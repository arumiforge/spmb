<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Http\Support;

/**
 * Lines of the Pengaturan language files for server-side text: `Copy::get('PengaturanSekolah.title')`
 * (`:name` placeholders). Falls back to the key, so a missing line shows up instead of breaking the page.
 */
final class Copy
{
    /**
     * @param  array<string, string|int>  $replace
     */
    public static function get(string $key, array $replace = []): string
    {
        $line = __($key, $replace);

        return is_string($line) ? $line : $key;
    }

    /**
     * Breadcrumbs of a settings page: "Pengaturan" (no link: there is no overview page yet), then the page.
     *
     * @return list<array{label: string}>
     */
    public static function crumbs(string $title): array
    {
        return [['label' => self::get('Pengaturan.crumb')], ['label' => $title]];
    }
}
