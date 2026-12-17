<?php

declare(strict_types=1);

use App\Http\Middleware\EnsureCentralHost;
use App\Http\Middleware\EnsureSchool;
use App\Http\Middleware\IdentifySchool;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Resolve the school from the host on every request (D-165); unknown hosts get a neutral 404.
        $middleware->append(IdentifySchool::class);

        $middleware->alias([
            'school' => EnsureSchool::class,
            'central' => EnsureCentralHost::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
