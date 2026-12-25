<?php

declare(strict_types=1);

namespace App\Modules\Situs\Support\Seo;

use App\Http\Frontend\Locales;
use App\Http\Frontend\PublicRoute;
use App\Modules\Situs\Contracts\AnnouncementPages;
use App\Modules\Situs\Providers\SitusServiceProvider;
use App\Platform\Modules\ModuleManager;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Support\Facades\Route;

/**
 * The public pages of the current school that search engines may list (sitemap.xml, D-149, D-235): the home page,
 * and the Situs pages while Situs is on (questions and answers only while `site.qna.enabled` is on),
 * and the announcements while one is visible. A page counts only when its route exists, so a page of a later stage appears by itself once it is registered.
 */
final readonly class SitePages
{
    /** Situs pages in menu order (D-235). */
    public const array SITUS = ['situs.persyaratan', 'situs.jadwal', 'situs.tanya-jawab', 'situs.panduan'];

    public function __construct(private ModuleManager $modules, private SchoolSettings $settings, private AnnouncementPages $announcements) {}

    /**
     * Base route names (no language prefix) of the listed pages.
     *
     * @return list<string>
     */
    public function names(): array
    {
        $names = [PublicRoute::HOME];

        if ($this->modules->isEnabled(SitusServiceProvider::KEY)) {
            foreach (self::SITUS as $name) {
                if ($name === 'situs.tanya-jawab' && $this->settings->get('site.qna.enabled') !== true) {
                    continue;
                }

                $names[] = $name;
            }
        }

        if ($this->announcements->open()) {
            $names[] = AnnouncementPages::LIST;
        }

        return array_values(array_filter($names, static fn (string $name): bool => Route::has($name)));
    }

    /**
     * The page in each of the school's languages: language code => root-relative path.
     *
     * @param  array<array-key, mixed>  $parameters  route parameters of a page such as /pengumuman/{slug}
     * @return array<string, string>
     */
    public static function localizedPaths(string $name, array $parameters = []): array
    {
        $paths = [];

        foreach (Locales::enabled() as $locale) {
            $route = PublicRoute::name($name, $locale);

            if (Route::has($route)) {
                $paths[$locale] = route($route, $parameters, false);
            }
        }

        return $paths;
    }

    /** Root-relative URL of a public page in the current language, or null when the route does not exist. */
    public static function localizedUrl(string $name): ?string
    {
        $route = PublicRoute::name($name, Locales::current());

        return Route::has($route) ? route($route, [], false) : null;
    }
}
