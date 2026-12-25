<?php

declare(strict_types=1);

namespace App\Modules\Situs\Support\Chrome;

use App\Http\Frontend\Locales;
use App\Http\Frontend\PublicRoute;
use App\Modules\Situs\Contracts\AnnouncementPages;
use App\Modules\Situs\Models\SiteQnaItem;
use App\Modules\Situs\Providers\SitusServiceProvider;
use App\Platform\Modules\ModuleManager;
use Illuminate\Http\Request;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;

/**
 * The public menu and the "Daftar" button (D-235): home always, the Situs pages only while Situs is on and their
 * route exists, questions and answers only while `site.qna.enabled` is on and at least one question is published,
 * announcements only while Pengumuman is on and one is visible.
 * URLs in the page language; `active` marks the page being shown. `site.menu` (D-264) only chooses what the menu
 * shows: a page left out of it stays reachable, in the sitemap and in the links of other pages.
 */
final readonly class Navigation
{
    /** Base route name => [label key in lang/<locale>/Situs.php, icon, needs the Situs module]. */
    private const array PAGES = [
        PublicRoute::HOME => ['nav.home', 'home-01', false],
        'situs.persyaratan' => ['nav.requirements', 'file-verified', true],
        'situs.jadwal' => ['nav.schedule', 'calendar-03', true],
        'situs.tanya-jawab' => ['nav.qna', 'message-question', true],
        'situs.panduan' => ['nav.guide', 'book-open-01', true],
        AnnouncementPages::LIST => ['nav.announcements', 'megaphone-01', false],
    ];

    /** Route name => its key in the `site.menu` setting. */
    public const array MENU_KEYS = [
        'situs.persyaratan' => 'persyaratan',
        'situs.jadwal' => 'jadwal',
        'situs.tanya-jawab' => 'tanya-jawab',
        'situs.panduan' => 'panduan',
        AnnouncementPages::LIST => 'pengumuman',
    ];

    /** R11's public form; the button shows only once that route exists. */
    public const string REGISTER_ROUTE = 'pendaftaran.formulir';

    public function __construct(
        private ModuleManager $modules,
        private SettingReader $settings,
        private Request $request,
        private AnnouncementPages $announcements,
    ) {}

    /**
     * The pages of the menu: those of pages() the school keeps in `site.menu`, and always the home page.
     *
     * @param  list<array{label: string, url: string, icon: string, active: bool, route: string}>  $pages
     * @return list<array{label: string, url: string, icon: string, active: bool, route: string}>
     */
    public function menu(array $pages): array
    {
        $chosen = $this->settings->raw('site.menu');

        if (! is_array($chosen)) {
            return $pages;
        }

        return array_values(array_filter($pages, static function (array $page) use ($chosen): bool {
            $key = self::MENU_KEYS[$page['route']] ?? null;

            return $key === null || in_array($key, $chosen, true);
        }));
    }

    /**
     * Every public page a visitor can open now, in or out of the menu.
     *
     * @return list<array{label: string, url: string, icon: string, active: bool, route: string}>
     */
    public function pages(): array
    {
        $locale = Locales::current();
        $current = $this->currentRoute();
        $situs = $this->situsOn();
        $items = [];

        foreach (self::PAGES as $route => [$label, $icon, $module]) {
            $name = PublicRoute::name($route, $locale);

            if (($module && ! $situs) || ! Route::has($name) || ! $this->hasContent($route)) {
                continue;
            }

            $items[] = [
                'label' => $this->label($label),
                'url' => route($name, [], false),
                'icon' => $icon,
                'active' => $current === $route,
                'route' => $route,
            ];
        }

        return $items;
    }

    /**
     * @return array{label: string, url: string}|null
     */
    public function register(): ?array
    {
        $name = PublicRoute::name(self::REGISTER_ROUTE, Locales::current());
        $name = Route::has($name) ? $name : self::REGISTER_ROUTE;

        return Route::has($name) ? ['label' => $this->label('nav.register'), 'url' => route($name, [], false)] : null;
    }

    public function situsOn(): bool
    {
        return $this->modules->isEnabled(SitusServiceProvider::KEY);
    }

    /** Base name of the current public route (`situs.jadwal` for `en.situs.jadwal`), or null. */
    public function currentRoute(): ?string
    {
        $route = $this->request->route();

        return $route instanceof RoutingRoute && is_string($route->getName()) ? PublicRoute::baseName($route->getName()) : null;
    }

    /** Pages that only show while there is something to read on them. */
    private function hasContent(string $route): bool
    {
        return match ($route) {
            'situs.tanya-jawab' => $this->settings->flag('site.qna.enabled') && SiteQnaItem::query()->published()->exists(),
            AnnouncementPages::LIST => $this->announcements->open(),
            default => true,
        };
    }

    private function label(string $key): string
    {
        $text = __('Situs.'.$key);

        return is_string($text) ? $text : $key;
    }
}
