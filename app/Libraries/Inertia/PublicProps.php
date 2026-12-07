<?php

declare(strict_types=1);

namespace App\Libraries\Inertia;

use App\Filters\WebsiteLanguage;
use App\Libraries\BrandingAssets;
use App\Libraries\Locales;
use CodeIgniter\HTTP\IncomingRequest;
use Modules\Situs\Libraries\FooterLinks;
use Modules\Situs\Libraries\SiteLink;
use Modules\Situs\Models\SiteNewsModel;
use Modules\Situs\Services\HomePopup;

/**
 * The chrome of the public website for React pages (PublicLayout, D-142): menu, top bar, news ticker, home
 * popup, footer and the offer to return to a remembered language. Mirrors app/Views/layouts/public.php and the
 * Situs panels it includes; the data comes from the same helpers and services, translated for the page's
 * language (D-109). Public pages merge it into their props and declare its language files:
 *
 *   return Inertia::render('Situs/Beranda', PublicProps::with([...], home: true), lang: PublicProps::lang(), ssr: true);
 *
 * Keep resources/js/types/public.ts (SiteChrome) in step with site().
 */
final class PublicProps
{
    /**
     * Language files the PublicLayout reads (App: shared labels; Publik: ticker, popup and home texts).
     */
    public const LANG = ['App', 'Publik'];

    /**
     * Hugeicons keys for the menu links (the old menu used Lucide names, public_nav()).
     */
    private const ICONS = [
        '/'           => 'home-01',
        'persyaratan' => 'clipboard',
        'jadwal'      => 'calendar-03',
        'cek-status'  => 'search',
        'panduan'     => 'book-open-01',
        'tanya-jawab' => 'message-question',
        'daftar'      => 'user-add-01',
    ];

    /**
     * @param array<string, mixed> $props Page props
     * @param bool                 $home  The home page: Beranda is the current menu item and the popup may show
     *
     * @return array<string, mixed>
     */
    public static function with(array $props = [], bool $home = false): array
    {
        return ['site' => static fn (): array => self::site($home), ...$props];
    }

    /**
     * @param list<string> $extra Language files of the page itself
     *
     * @return list<string>
     */
    public static function lang(array $extra = []): array
    {
        return array_values(array_unique([...self::LANG, ...$extra]));
    }

    /**
     * @return array<string, mixed>
     */
    public static function site(bool $home = false): array
    {
        $menu     = public_nav();
        $phone    = (string) setting('School.phone');
        $whatsapp = (string) setting('School.whatsapp');
        $situs    = service('modules')->isEnabled('Situs');

        $nav      = [];
        $register = null;

        foreach ($menu as $item) {
            $url  = trim((string) $item['url'], '/');
            $link = [
                'label'  => (string) $item['label'],
                'url'    => site_url($url === '' ? '/' : $url),
                'icon'   => self::ICONS[$item['url']] ?? self::ICONS[$url] ?? 'link-01',
                'active' => $home ? $item['url'] === '/' : (bool) $item['active'],
            ];

            if ($url === 'daftar') {
                $register = ['label' => lang('App.navRegister'), 'url' => $link['url']];
            } else {
                $nav[] = $link;
            }
        }

        return [
            'nav'      => $nav,
            'register' => $register,
            'logoWide' => self::wideLogo(),
            'motto'    => setting_localized('School.motto'),
            'tagline'  => setting_localized('School.tagline'),
            'social'   => school_social_links(),
            'contact'  => [
                'address'     => setting_localized('School.address'),
                'phone'       => $phone,
                'phoneHref'   => $phone !== '' ? 'tel:' . preg_replace('/[^0-9+]/', '', $phone) : '',
                'whatsapp'    => $whatsapp,
                'whatsappUrl' => $whatsapp !== '' ? whatsapp_url($whatsapp) : '',
                'email'       => (string) setting('School.email'),
            ],
            'footerLinks' => $situs ? FooterLinks::visible($menu) : [],
            'footerText'  => setting_localized('School.footerText'),
            'year'        => (int) date('Y'),
            'developedBy' => lang('App.developedBy'),
            'partner'     => self::partner(),
            'ticker'      => $situs ? self::ticker() : null,
            'popup'       => $situs && $home ? self::popup() : null,
            'suggestion'  => self::languageSuggestion(),
        ];
    }

    /**
     * Landscape logo (light and dark) when the school set one; it replaces logo + name in the navbar.
     *
     * @return array{light: string, dark: string}|null
     */
    private static function wideLogo(): ?array
    {
        $wide = BrandingAssets::url('logoWide');

        return $wide === null ? null : ['light' => $wide, 'dark' => BrandingAssets::url('logoWideDark') ?? $wide];
    }

    /**
     * Parent organisation shown in the footer (D-092).
     *
     * @return array{name: string, logo: string|null}|null
     */
    private static function partner(): ?array
    {
        $name = (string) setting('School.partnerName');
        $logo = BrandingAssets::url('partnerLogo');

        return $name === '' && $logo === null ? null : ['name' => $name, 'logo' => $logo];
    }

    /**
     * News ticker ("Berita singkat", Situs.news* settings, site_news), as the public_top panel shows it.
     *
     * @return array{interval: int, items: list<array{text: string, url: string|null, external: bool}>}|null
     */
    private static function ticker(): ?array
    {
        if (! (bool) setting('Situs.newsEnabled')) {
            return null;
        }

        $items = [];

        foreach (model(SiteNewsModel::class)->visible() as $row) {
            $url     = (string) $row['url'];
            $items[] = [
                'text'     => localized($row, 'text'),
                'url'      => $url !== '' ? SiteLink::href($url) : null,
                'external' => $url !== '' && SiteLink::isExternal($url),
            ];
        }

        if ($items === []) {
            return null;
        }

        return ['interval' => max(3, min(30, (int) setting('Situs.newsInterval'))) * 1000, 'items' => $items];
    }

    /**
     * The home popup (HomePopup::forPage), with the admin preview ("?popup=pratinjau") as the old home page has it.
     *
     * @return array<string, mixed>|null
     */
    private static function popup(): ?array
    {
        $preview = service('request')->getGet('popup') === 'pratinjau' && HomePopup::canManage();
        $popup   = HomePopup::forPage($preview);

        if ($popup === null) {
            return null;
        }

        if ($popup['title'] === '') {
            $popup['title'] = (string) setting('School.name');
        }

        return $popup;
    }

    /**
     * The offer to switch back to the language chosen before (D-109, partials/bahasa_saran): on an Indonesian
     * page, when the language cookie says English or Arabic and the visitor came from outside the website.
     * Texts are in the remembered language.
     *
     * @return array{code: string, dir: string, text: string, go: string, stay: string, url: string, stayUrl: string}|null
     */
    public static function languageSuggestion(): ?array
    {
        $request = service('request');

        if (! $request instanceof IncomingRequest || Locales::current() !== Locales::DEFAULT || $request->getMethod() !== 'GET') {
            return null;
        }

        $remembered = (string) $request->getCookie(Locales::COOKIE);

        if ($remembered === Locales::DEFAULT || ! in_array($remembered, Locales::ALL, true) || ! Locales::isEnabled($remembered) || WebsiteLanguage::fromThisSite($request)) {
            return null;
        }

        return [
            'code'    => $remembered,
            'dir'     => Locales::direction($remembered),
            'text'    => lang('App.languageSuggest', [], $remembered),
            'go'      => lang('App.languageSuggestGo', [], $remembered),
            'stay'    => lang('App.languageSuggestStay'),
            'url'     => Locales::currentUrlIn($remembered),
            'stayUrl' => Locales::currentUrlIn(Locales::DEFAULT),
        ];
    }
}
