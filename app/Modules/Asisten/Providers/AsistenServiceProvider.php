<?php

declare(strict_types=1);

namespace App\Modules\Asisten\Providers;

use App\Modules\Asisten\Jobs\PruneQuestions;
use App\Modules\Asisten\Support\WidgetProps;
use App\Platform\Modules\Contracts\GuideSection;
use App\Platform\Modules\Contracts\MenuItem;
use App\Platform\Modules\ModuleServiceProvider;
use App\Platform\Permissions\PermissionRegistry;
use Illuminate\Cache\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Bus\PendingDispatch;
use Illuminate\Http\Request;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Event;
use Inertia\Inertia;
use Override;

/**
 * Tanya Asisten (D-110, D-278…D-281): the help widget of the public website. Quick choices first, then the Tanya
 * Jawab search, then the AI (App\Central\Ai, limited by the plan), then the committee's WhatsApp.
 */
final class AsistenServiceProvider extends ModuleServiceProvider
{
    public const string KEY = 'asisten';

    #[Override]
    public function register(): void
    {
        parent::register();

        // Outside the registry's `web` group: the widget's endpoints use no session (as the SEO routes of Situs).
        $this->app->booting(static function (Application $app): void {
            if (! $app->routesAreCached()) {
                $app->make(Router::class)->middleware(['school', 'module:'.self::KEY])->group(__DIR__.'/../Routes/widget.php');
            }
        });

        // Named limiters in the school's cache, so the same address counts per school. Added when the limiter is
        // resolved, not at boot: that would open the cache before a school is known.
        $this->app->afterResolving(RateLimiter::class, static function (RateLimiter $limiter): void {
            foreach (['tanya' => 'questions_per_minute', 'pilihan' => 'choices_per_minute'] as $name => $key) {
                $limiter->for('asisten-'.$name, static fn (Request $request): Limit => Limit::perMinute(config()->integer('asisten.'.$key))->by($request->getHost().'|'.$request->ip()));
            }
        });
    }

    public function boot(): void
    {
        // Shared again on every matched route, as the `site` prop of Situs (Octane flushes shared props).
        Event::listen(RouteMatched::class, static function (): void {
            Inertia::share('asisten', static fn (Request $request): ?array => resolve(WidgetProps::class)->for($request));
        });
    }

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return 'Tanya Asisten';
    }

    public function permissions(): array
    {
        $registry = resolve(PermissionRegistry::class);

        return ['asisten.atur' => $registry->label('asisten.atur'), 'asisten.ai' => $registry->label('asisten.ai')];
    }

    public function menu(): array
    {
        return [new MenuItem('asisten', 'Tanya Asisten', route: 'asisten', permission: 'asisten.atur', icon: 'message-circle-question-mark', group: 'situs', order: 67)];
    }

    public function guideSections(): array
    {
        return [new GuideSection('tanya-asisten', 'Tanya Asisten', 'asisten/tanya-asisten', order: 67, permission: 'asisten.atur')];
    }

    #[Override]
    public function routes(): void
    {
        foreach (glob(__DIR__.'/../Staff/Routes/*.php') ?: [] as $path) {
            require $path;
        }
    }

    #[Override]
    public function schedule(Schedule $schedule): void
    {
        $schedule->call(fn () => $this->forEachSchool(static fn (): PendingDispatch => dispatch(new PruneQuestions)))
            ->name('asisten:prune')
            ->dailyAt('02:40')
            ->onOneServer();
    }
}
