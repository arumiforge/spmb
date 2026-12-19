<?php

declare(strict_types=1);

namespace App\Modules\Situs\Providers;

use App\Http\Frontend\PublicRoute;
use App\Modules\Situs\Contracts\NoVisitorCounts;
use App\Modules\Situs\Contracts\VisitorCounts;
use App\Modules\Situs\Support\PageSeo;
use App\Modules\Situs\Support\SiteChrome;
use App\Platform\Modules\ModuleServiceProvider;
use App\Platform\Permissions\PermissionRegistry;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Event;
use Inertia\Inertia;
use Override;

/**
 * Situs (rewrite plan §13 R10; D-072, D-081…D-109, D-149, D-235): the public website of a school in Indonesian,
 * English and Arabic, server-side rendered — home (`beranda`, routes/web.php), requirements, schedule, questions and
 * answers and the guide for applicants (Routes/public.php, behind the module gate: 404 when Situs is off), the site
 * chrome (`site` page prop: menu, ticker, popup, footer) and the SEO routes (Routes/seo.php: sitemap.xml, robots.txt,
 * share image), which every school host answers whether Situs is on or off.
 *
 * The admin pages (ticker, popup, questions, footer links) are R16.
 */
final class SitusServiceProvider extends ModuleServiceProvider
{
    public const string KEY = 'situs';

    #[Override]
    public function register(): void
    {
        parent::register();

        // Analitik binds its own counts (AnalitikServiceProvider, D-236).
        $this->app->bindIf(VisitorCounts::class, NoVisitorCounts::class);

        $this->registerSeoRoutes();
    }

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return 'Situs sekolah';
    }

    public function permissions(): array
    {
        return ['situs.kelola' => resolve(PermissionRegistry::class)->label('situs.kelola')];
    }

    /**
     * The `site` and `seo` page props of public pages (PublicRoute::isPublic), R11's public form included; null on
     * every other page. Shared again on every matched route, because HandleInertiaRequests flushes the shared props
     * after each request (Octane); closures, so they are only worked out when a page renders.
     */
    public function boot(): void
    {
        Event::listen(RouteMatched::class, static function (): void {
            Inertia::share([
                'site' => static fn (Request $request): ?array => PublicRoute::isPublic($request) ? resolve(SiteChrome::class)->data() : null,
                'seo' => static fn (Request $request): ?array => PublicRoute::isPublic($request) ? resolve(PageSeo::class)->data() : null,
            ]);
        });
    }

    public function routes(): void
    {
        require __DIR__.'/../Routes/public.php';
    }

    /**
     * Routes/seo.php outside the module gate (a search engine must get an answer even when Situs is off), with the
     * `school` middleware only: no session or cookie. Registered in a `booting` callback, like the platform routes
     * of Referensi, because the registry loads module routes inside the gate.
     */
    private function registerSeoRoutes(): void
    {
        $this->app->booting(static function (Application $app): void {
            if ($app->routesAreCached()) {
                return;
            }

            $app->make(Router::class)->middleware(['school'])->group(__DIR__.'/../Routes/seo.php');
        });
    }
}
