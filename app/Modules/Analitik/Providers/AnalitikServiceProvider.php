<?php

declare(strict_types=1);

namespace App\Modules\Analitik\Providers;

use App\Modules\Analitik\Http\Middleware\CountVisit;
use App\Modules\Analitik\Jobs\FlushVisits;
use App\Modules\Analitik\Support\AnalitikVisitorCounts;
use App\Modules\Situs\Contracts\VisitorCounts;
use App\Platform\Modules\ModuleServiceProvider;
use App\Platform\Permissions\PermissionRegistry;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Bus\PendingDispatch;
use Illuminate\Routing\Router;
use Override;

/**
 * Analitik (rewrite plan §13 R10; D-106, D-149, D-236): counts page views and unique visitors of the public pages per
 * day without personal data (no IP stored, no tracking cookie; a daily salted hash lives only in Valkey for the
 * day), skips bots and signed-in staff, and writes the totals to the school's aggregate tables (analytics_daily,
 * analytics_daily_breakdowns) in batches through a queued job. The footer counter reads those totals while
 * `analytics.footer_counter` is on. The admin pages are R16.
 *
 * Wiring: CountVisit is pushed onto the `web` middleware group (it skips every route that is not a public page),
 * FlushVisits runs every five minutes for each school where the module is on, and AnalitikVisitorCounts replaces
 * Situs' NoVisitorCounts (this provider registers after SitusServiceProvider, whose binding is a bindIf).
 */
final class AnalitikServiceProvider extends ModuleServiceProvider
{
    public const string KEY = 'analitik';

    /** Minutes between two FlushVisits runs of a school. */
    public const int FLUSH_MINUTES = 5;

    #[Override]
    public function register(): void
    {
        parent::register();

        $this->app->bind(VisitorCounts::class, AnalitikVisitorCounts::class);
    }

    public function boot(Router $router): void
    {
        $router->pushMiddlewareToGroup('web', CountVisit::class);
    }

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return 'Statistik pengunjung';
    }

    public function permissions(): array
    {
        return ['analitik.view' => resolve(PermissionRegistry::class)->label('analitik.view')];
    }

    #[Override]
    public function schedule(Schedule $schedule): void
    {
        $schedule->call(fn () => $this->forEachSchool(static fn (): PendingDispatch => dispatch(new FlushVisits)))
            ->name('analitik:flush')
            ->cron('*/'.self::FLUSH_MINUTES.' * * * *')
            ->onOneServer();
    }
}
