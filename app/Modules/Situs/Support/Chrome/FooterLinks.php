<?php

declare(strict_types=1);

namespace App\Modules\Situs\Support\Chrome;

use App\Http\Frontend\Locales;
use App\Modules\Situs\Contracts\AnnouncementPages;

/**
 * The "Tautan" column of the footer (D-105) from `site.footer_links`: a list of
 * `{label, label_en?, label_ar?, url, active?}`, edited in R16. Entries of the wrong shape, hidden ones, unsafe
 * addresses and links to pages that are switched off are left out; at most twelve. Without a stored list the footer
 * links the questions and answers, the guide for applicants and the announcements while they are on, also when the menu
 * leaves them out.
 */
final readonly class FooterLinks
{
    public const int MAX = 12;

    /** Pages the footer links by default, in this order. */
    private const array DEFAULTS = ['situs.tanya-jawab', 'situs.panduan', AnnouncementPages::LIST];

    /** Paths (without language prefix) of the public pages, so a stored link to a switched-off page hides. */
    public const array PAGE_PATHS = [
        '/persyaratan' => 'situs.persyaratan',
        '/jadwal' => 'situs.jadwal',
        '/tanya-jawab' => 'situs.tanya-jawab',
        '/panduan-pendaftaran' => 'situs.panduan',
        '/pengumuman' => AnnouncementPages::LIST,
    ];

    public function __construct(private SettingReader $settings) {}

    /**
     * @param  list<array{label: string, url: string, icon: string, active: bool, route: string}>  $pages  Navigation::pages()
     * @return list<array{label: string, href: string, external: bool}>
     */
    public function visible(array $pages): array
    {
        $menu = array_column($pages, null, 'route');
        $stored = $this->settings->raw('site.footer_links');

        if (! is_array($stored) || $stored === []) {
            return array_values(array_map(
                static fn (string $route): array => ['label' => $menu[$route]['label'], 'href' => $menu[$route]['url'], 'external' => false],
                array_filter(self::DEFAULTS, static fn (string $route): bool => isset($menu[$route])),
            ));
        }

        $links = [];

        foreach ($stored as $entry) {
            $link = is_array($entry) ? $this->link($entry, $menu) : null;

            if ($link !== null && ! in_array($link['href'], array_column($links, 'href'), true)) {
                $links[] = $link;
            }

            if (count($links) === self::MAX) {
                break;
            }
        }

        return $links;
    }

    /**
     * @param  array<mixed>  $entry
     * @param  array<string, array{label: string, url: string, icon: string, active: bool, route: string}>  $menu
     * @return array{label: string, href: string, external: bool}|null
     */
    private function link(array $entry, array $menu): ?array
    {
        $url = is_string($entry['url'] ?? null) ? trim($entry['url']) : '';
        $label = $this->label($entry);

        if ($label === '' || $url === '' || ($entry['active'] ?? true) === false) {
            return null;
        }

        if (Identity::isWebAddress($url)) {
            return ['label' => $label, 'href' => $url, 'external' => true];
        }

        // Internal: one root-relative path, never `//host` or a script URL.
        if (preg_match('#^/(?!/)[^\s\\\\]*$#', $url) !== 1) {
            return null;
        }

        $page = self::pagePath($url);
        $route = $page === null ? null : self::PAGE_PATHS[$page];

        if ($route !== null) {
            return isset($menu[$route]) ? ['label' => $label, 'href' => $menu[$route]['url'], 'external' => false] : null;
        }

        return ['label' => $label, 'href' => $url, 'external' => false];
    }

    /** The public page an address of the site points to (a key of PAGE_PATHS), or null for any other address. */
    public static function pagePath(string $url): ?string
    {
        if (! str_starts_with($url, '/')) {
            return null;
        }

        $path = rtrim((string) parse_url($url, PHP_URL_PATH), '/');

        return isset(self::PAGE_PATHS[$path]) ? $path : null;
    }

    /**
     * @param  array<mixed>  $entry
     */
    private function label(array $entry): string
    {
        $locale = Locales::current();
        $translated = $entry['label_'.$locale] ?? null;
        $label = is_string($translated) && trim($translated) !== '' ? $translated : ($entry['label'] ?? null);

        return is_string($label) ? trim($label) : '';
    }
}
