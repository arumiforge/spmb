<?php

declare(strict_types=1);

namespace App\Central\Server;

use Illuminate\Support\ServiceProvider;

/**
 * "Kondisi server" (D-203): the Platform Admin page with the server's state, and the health checks it shares with
 * `GET /kesehatan`.
 */
final class ServerServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (! $this->app->routesAreCached()) {
            $this->loadRoutesFrom(__DIR__.'/routes.php');
        }
    }
}
