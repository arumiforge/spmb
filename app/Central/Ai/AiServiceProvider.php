<?php

declare(strict_types=1);

namespace App\Central\Ai;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Exceptions\Handler;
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
        // A refused form is flashed back into the session as old input; a key must not be part of it.
        $this->callAfterResolving(ExceptionHandler::class, static function (ExceptionHandler $handler): void {
            if ($handler instanceof Handler) {
                $handler->dontFlash('api_key');
            }
        });

        if (! $this->app->routesAreCached() && is_file(__DIR__.'/routes.php')) {
            $this->loadRoutesFrom(__DIR__.'/routes.php');
        }
    }
}
