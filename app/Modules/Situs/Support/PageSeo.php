<?php

declare(strict_types=1);

namespace App\Modules\Situs\Support;

use App\Central\Models\School;
use App\Http\Frontend\Locales;
use App\Http\Frontend\PublicRoute;
use App\Http\Frontend\SchoolBranding;
use App\Modules\Situs\Data\SeoAlternateData;
use App\Modules\Situs\Data\SeoData;
use App\Modules\Situs\Support\Chrome\Navigation;
use App\Modules\Situs\Support\Seo\JsonLd;
use App\Modules\Situs\Support\Seo\SeoHost;
use App\Modules\Situs\Support\Seo\SeoText;
use App\Modules\Situs\Support\Seo\ShareImage;
use App\Modules\Situs\Support\Seo\SitePages;
use App\Platform\Settings\Contracts\SchoolSettings;
use App\Support\Casts\Translations;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;

/**
 * The `seo` page prop of every public page (D-149, D-235): title, description, canonical URL without query,
 * hreflang alternates, Open Graph and Twitter with the share image, robots and JSON-LD. Shared by
 * SitusServiceProvider for public requests only; rendered by resources/js/components/public/SeoHead.tsx.
 *
 * The page is known from its route name without the language prefix: the home page takes `site.seo.title` and
 * `site.seo.description` (Indonesian when not translated), other pages their texts in lang/<locale>/SitusSeo.php
 * (`pages.<key>`, e.g. `situs.persyaratan` → `persyaratan`, `pendaftaran.formulir` → `pendaftaran-formulir`), and a
 * page without texts there the school name and the general description. A page about one record (an announcement)
 * gives its own title and description with describe() before it renders.
 */
final readonly class PageSeo
{
    /** Open Graph locale per page language. */
    public const array OG_LOCALES = ['id' => 'id_ID', 'en' => 'en_US', 'ar' => 'ar_AR'];

    /** Request attribute of describe(). */
    private const string OWN = 'spmb.seo.own';

    public function __construct(private Request $request, private SchoolSettings $settings) {}

    /**
     * Title and description of a page that shows one public record, in place of the texts of SitusSeo. Kept on the
     * request, so nothing stays behind between requests. Such a page may be listed by search engines.
     */
    public static function describe(Request $request, string $title, string $description): void
    {
        $request->attributes->set(self::OWN, ['title' => $title, 'description' => $description]);
    }

    /**
     * The prop as plain data (camelCase keys, as SeoData declares them).
     *
     * @return array<array-key, mixed>
     */
    public function data(): array
    {
        return $this->build()->toArray();
    }

    public function build(): SeoData
    {
        $host = SeoHost::for($this->request);
        $locale = Locales::current();
        $school = SchoolBranding::current()->name();
        $page = $this->page();
        $isHome = $page === PublicRoute::HOME;

        if (! School::current() instanceof School) {
            return $this->central($host, $locale, $school, $page);
        }

        $own = $this->own();
        $title = $isHome ? ($this->translated('site.seo.title', $locale) ?? '') : SeoText::get('pages.'.self::key($page).'.title');
        $title = $own['title'] ?? $title;
        $description = $isHome ? $this->translated('site.seo.description', $locale) : null;
        $description ??= $own['description'] ?? SeoText::get('pages.'.self::key($page).'.description', ['school' => $school]);

        if ($description === '') {
            $description = SeoText::get('pages.default.description', ['school' => $school]);
        }

        $image = ShareImage::current();
        $imageUrl = $host->url(route('situs.gambar-bagikan', [], false)).'?v='.$image->version();
        $languages = $this->alternates($host, $page);

        return new SeoData(
            title: $title,
            shareTitle: match (true) {
                $title === '' => $school,
                $isHome => $title,
                default => $title.' · '.$school,
            },
            description: $description !== '' ? $description : null,
            canonical: $host->url($this->request->getPathInfo()),
            robots: $host->indexable() && $this->listed($page) ? 'index, follow' : 'noindex, nofollow',
            siteName: $school,
            ogLocale: self::OG_LOCALES[$locale] ?? self::OG_LOCALES[Locales::DEFAULT],
            ogLocaleAlternates: array_values(array_map(
                static fn (string $code): string => self::OG_LOCALES[$code] ?? $code,
                array_filter(Locales::enabled(), static fn (string $code): bool => $code !== $locale),
            )),
            alternates: $languages,
            image: $imageUrl,
            imageAlt: SeoText::get('shareImageAlt', ['school' => $school]),
            imageWidth: ShareImage::WIDTH,
            imageHeight: ShareImage::HEIGHT,
            jsonLd: [JsonLd::encode(JsonLd::school($host, $imageUrl))],
        );
    }

    /**
     * The central host's public pages (the platform front page): no school settings, no share image, no JSON-LD.
     */
    private function central(SeoHost $host, string $locale, string $name, string $page): SeoData
    {
        return new SeoData(
            title: '',
            shareTitle: $name,
            description: null,
            canonical: $host->url($this->request->getPathInfo()),
            robots: $host->indexable() ? 'index, follow' : 'noindex, nofollow',
            siteName: $name,
            ogLocale: self::OG_LOCALES[$locale] ?? self::OG_LOCALES[Locales::DEFAULT],
            ogLocaleAlternates: [],
            alternates: $this->alternates($host, $page),
            image: null,
            imageAlt: $name,
            imageWidth: ShareImage::WIDTH,
            imageHeight: ShareImage::HEIGHT,
            jsonLd: [],
        );
    }

    /** The lang key of a page: `situs.` dropped, dots become dashes. */
    public static function key(string $page): string
    {
        return str_replace('.', '-', (string) preg_replace('/^situs\./', '', $page));
    }

    /**
     * Whether search engines may list this page: the sitemap pages, the registration form and a page that
     * described its own public record. Every other public page
     * (the finish page of the form, later the status pages) stays `noindex` (D-239).
     */
    private function listed(string $page): bool
    {
        return $page === Navigation::REGISTER_ROUTE || $this->own() !== null || in_array($page, resolve(SitePages::class)->names(), true);
    }

    /**
     * @return array{title: string, description: string}|null
     */
    private function own(): ?array
    {
        $own = $this->request->attributes->get(self::OWN);

        return is_array($own) && is_string($own['title'] ?? null) && is_string($own['description'] ?? null)
            ? ['title' => $own['title'], 'description' => $own['description']]
            : null;
    }

    /** Route name of the page without its language prefix (`en.situs.jadwal` → `situs.jadwal`). */
    private function page(): string
    {
        $route = $this->request->route();
        $name = $route instanceof Route ? $route->getName() : null;

        return is_string($name) ? PublicRoute::baseName($name) : PublicRoute::HOME;
    }

    /**
     * hreflang links: the page in each of the school's languages and `x-default` (Indonesian); none with one language.
     *
     * @return list<SeoAlternateData>
     */
    private function alternates(SeoHost $host, string $page): array
    {
        $route = $this->request->route();
        $paths = SitePages::localizedPaths($page, $route instanceof Route ? $route->originalParameters() : []);

        if (count($paths) < 2) {
            return [];
        }

        $alternates = [];

        foreach ($paths as $code => $path) {
            $alternates[] = new SeoAlternateData(hreflang: $code, href: $host->url($path));
        }

        if (isset($paths[Locales::DEFAULT])) {
            $alternates[] = new SeoAlternateData(hreflang: 'x-default', href: $host->url($paths[Locales::DEFAULT]));
        }

        return $alternates;
    }

    /** A Translated setting in `$locale`, Indonesian when not translated; null when empty. */
    private function translated(string $key, string $locale): ?string
    {
        $value = $this->settings->get($key);

        if (! is_array($value) || ! is_string($value['id'] ?? null) || trim($value['id']) === '') {
            return null;
        }

        /** @var array{id: string, en?: string|null, ar?: string|null} $value */
        $text = Translations::in($value, $locale);

        return $text !== null && trim($text) !== '' ? trim($text) : null;
    }
}
