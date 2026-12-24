<?php

declare(strict_types=1);

namespace App\Modules\Situs\Support;

use App\Central\Models\School;
use App\Http\Frontend\Locales;
use App\Http\Frontend\PublicRoute;
use App\Modules\Situs\Contracts\VisitorCounts;
use App\Modules\Situs\Support\Chrome\FooterLinks;
use App\Modules\Situs\Support\Chrome\Identity;
use App\Modules\Situs\Support\Chrome\Navigation;
use App\Modules\Situs\Support\Chrome\Popup;
use App\Modules\Situs\Support\Chrome\SettingReader;
use App\Modules\Situs\Support\Chrome\Ticker;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Number;

/**
 * The `site` page prop of every public page (D-235): menu, register button, logos, contacts, social links, footer
 * links, news ticker, popup and visitor counter, in the shape of `SiteChrome` (resources/js/components/public/
 * types.ts). Shared by SitusServiceProvider for public requests only, so R11's public pages get it too. Built per
 * call from the school's settings (Octane); the parts live in Support/Chrome. The popup shows on the home page only
 * (D-104); while Situs is off only the identity, the home link and the register button remain (no ticker, no popup).
 *
 * @phpstan-type Chrome array{
 *     nav: list<array{label: string, url: string, icon: string, active: bool}>,
 *     register: array{label: string, url: string}|null,
 *     logoWide: array{light: string, dark: string}|null,
 *     motto: string,
 *     tagline: string,
 *     social: list<array{network: string, label: string, url: string}>,
 *     contact: array{address: string, phone: string, phoneHref: string, whatsapp: string, whatsappUrl: string, email: string},
 *     footerLinks: list<array{label: string, href: string, external: bool}>,
 *     footerText: string,
 *     year: int,
 *     developedBy: string,
 *     partner: array{name: string, logo: string|null}|null,
 *     ticker: array{interval: int, items: list<array{text: string, url: string|null, external: bool}>}|null,
 *     popup: array{title: string, html: string, image: string|null, attachment: null, button: array{label: string, url: string, external: bool}|null, frequency: 'once'|'daily'|'always', version: int, preview: bool}|null,
 *     visitors: array{today: string, month: string, total: string, labels: array{today: string, month: string, total: string}}|null
 * }
 */
final readonly class SiteChrome
{
    public function __construct(private Request $request) {}

    /**
     * Null without a current school (the layout then falls back to defaultChrome()).
     *
     * @return Chrome|null
     */
    public function data(): ?array
    {
        if (! School::current() instanceof School) {
            return null;
        }

        $settings = resolve(SettingReader::class);
        $navigation = resolve(Navigation::class);
        $identity = new Identity($settings);
        $pages = $navigation->pages();
        $situs = $navigation->situsOn();

        return [
            'nav' => array_map(static fn (array $item): array => [
                'label' => $item['label'], 'url' => $item['url'], 'icon' => $item['icon'], 'active' => $item['active'],
            ], $navigation->menu($pages)),
            'register' => $navigation->register(),
            'logoWide' => $identity->logoWide(),
            'motto' => $identity->motto(),
            'tagline' => $identity->tagline(),
            'social' => $identity->social(),
            'contact' => $identity->contact(),
            'footerLinks' => new FooterLinks($settings)->visible($pages),
            'footerText' => $settings->translated('site.footer_text'),
            'year' => CarbonImmutable::now()->year,
            'developedBy' => $this->text('App.developedBy'),
            'partner' => $identity->partner(),
            'ticker' => $situs ? resolve(Ticker::class)->data() : null,
            'popup' => $situs && $navigation->currentRoute() === PublicRoute::HOME ? new Popup($settings)->data($this->wantsPreview()) : null,
            'visitors' => $this->visitors(),
        ];
    }

    /** `/?popup=pratinjau`, only for signed-in staff who manage the website; anyone else gets the normal page. */
    private function wantsPreview(): bool
    {
        return $this->request->query(Popup::PREVIEW_QUERY) === Popup::PREVIEW_VALUE
            && Gate::forUser($this->request->user('web'))->allows('situs.kelola');
    }

    /**
     * Footer counter (D-106, D-236): the counts of Analitik formatted for the page language; null while it is off.
     *
     * @return array{today: string, month: string, total: string, labels: array{today: string, month: string, total: string}}|null
     */
    private function visitors(): ?array
    {
        $counts = resolve(VisitorCounts::class)->footer();

        if ($counts === null) {
            return null;
        }

        $locale = Locales::current();
        $format = static fn (int $n): string => (string) Number::format($n, locale: $locale);

        return [
            'today' => $format($counts['today']),
            'month' => $format($counts['month']),
            'total' => $format($counts['total']),
            'labels' => [
                'today' => $this->text('Analitik.footer.today'),
                'month' => $this->text('Analitik.footer.month'),
                'total' => $this->text('Analitik.footer.total'),
            ],
        ];
    }

    private function text(string $key): string
    {
        $text = __($key);

        return is_string($text) ? $text : '';
    }
}
