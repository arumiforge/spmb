<?php

declare(strict_types=1);

namespace App\Central\Billing\Http;

use App\Tenancy\DomainSchoolFinder;
use Illuminate\Support\Facades\Route;

/**
 * Registers billing pages on every central host behind `auth:platform` (like the other platform pages). Names are
 * given on the first central host only (`route:cache` rejects a name used twice), so the callback gets `$named`.
 * POST routes add `throttle:20,1` themselves.
 */
final class PlatformRoutes
{
    /**
     * @param  callable(bool): void  $routes
     */
    public static function group(string $lang, callable $routes): void
    {
        foreach (array_values(resolve(DomainSchoolFinder::class)->centralHosts()) as $index => $host) {
            Route::domain($host)
                ->middleware(['web', 'central', 'auth:platform', 'lang:'.$lang])
                ->group(static function () use ($routes, $index): void {
                    $routes($index === 0);
                });
        }
    }
}
