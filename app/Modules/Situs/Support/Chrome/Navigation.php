<?php

declare(strict_types=1);

namespace App\Modules\Situs\Support\Chrome;

use App\Http\Frontend\Locales;
use App\Http\Frontend\PublicRoute;
use App\Modules\Situs\Models\SiteQnaItem;
use App\Modules\Situs\Providers\SitusServiceProvider;
use App\Platform\Modules\ModuleManager;
use Illuminate\Http\Request;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;

/**
 * The public menu and the "Daftar" button (D-235): home always, the Situs pages only while Situs is on and their
 * route exists, questions and answers only while `site.qna.enabled` is on and at least one question is published.
 * URLs in the page language; `active` marks the page being shown.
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
    ];

    /** R11's public form; the button shows only once that route exists. */
    public const string REGISTER_ROUTE = 'pendaftaran.formulir';

    public function __construct(
        private ModuleManager $modules,
        private SettingReader $settings,
        private Request $request,
    ) {}

    /**
     * @return list<array{label: string, url: string, icon: string, active: bool, route: string}>
     */
    public function items(): array
    {
        $locale = Locales::current();
        $current = $this->currentRoute();
        $situs = $this->situsOn();
        $items = [];

        foreach (self::PAGES as $route => [$label, $icon, $module]) {
            $name = PublicRoute::name($route, $locale);

            if (($module && ! $situs) || ! Route::has($name) || ($route === 'situs.tanya-jawab' && ! $this->hasQuestions())) {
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

    private function hasQuestions(): bool
    {
        return $this->settings->flag('site.qna.enabled') && SiteQnaItem::query()->published()->exists();
    }

    private function label(string $key): string
    {
        $text = __('Situs.'.$key);

        return is_string($text) ? $text : $key;
    }
}
