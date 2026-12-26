<?php

declare(strict_types=1);

namespace App\Central\Ai;

use Illuminate\Support\ServiceProvider;
use Override;

/**
 * The platform's AI connections (D-278): the gateway used by Tanya Asisten and the Platform Admin page "Koneksi AI".
 */
final class AiServiceProvider extends ServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->bind(AiConnector::class, PrismConnector::class);
    }

    public function boot(): void
    {
        if (! $this->app->routesAreCached() && is_file(__DIR__.'/routes.php')) {
            $this->loadRoutesFrom(__DIR__.'/routes.php');
        }
    }
}
