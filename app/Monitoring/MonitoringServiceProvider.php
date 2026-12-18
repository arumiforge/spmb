<?php

declare(strict_types=1);

namespace App\Monitoring;

use Illuminate\Cache\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;

/**
 * Error reporting (D-198, D-222): the browser's `POST /errors` route and its rate limit. Server errors are reported
 * by the Sentry SDK (bootstrap/app.php, config/sentry.php).
 */
final class MonitoringServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Defined once the limiter is first used: resolving it during boot would build its cache store before a
        // worker's cache prefix is set (as AdminsServiceProvider does with the gate).
        $this->callAfterResolving(RateLimiter::class, static function (RateLimiter $limiter): void {
            $limiter->for('browser-errors', static function (Request $request): Limit {
                $perMinute = config('monitoring.browser_per_minute');

                return Limit::perMinute(is_int($perMinute) && $perMinute > 0 ? $perMinute : 10)
                    ->by('browser-errors|'.$request->getHost().'|'.$request->ip());
            });
        });

        if (! $this->app->routesAreCached()) {
            $this->loadRoutesFrom(__DIR__.'/routes.php');
        }
    }
}
