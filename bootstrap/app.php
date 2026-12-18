<?php

declare(strict_types=1);

use App\Auth\Accounts;
use App\Auth\AuthContext;
use App\Auth\Http\Middleware\EnsureAccountActive;
use App\Auth\Http\Middleware\EnsurePasswordChanged;
use App\Auth\Http\Middleware\EnsureTwoFactorEnrolled;
use App\Http\Frontend\ErrorPage;
use App\Http\Frontend\TypeScriptServiceProvider;
use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\EnableSsr;
use App\Http\Middleware\EnsureCentralHost;
use App\Http\Middleware\EnsureSchool;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\IdentifySchool;
use App\Http\Middleware\SetPublicLocale;
use App\Http\Middleware\ShareTranslations;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Inertia\Ssr\HttpGateway;
use Sentry\Laravel\Integration;

return Application::configure(basePath: dirname(__DIR__))
    ->withProviders([
        TypeScriptServiceProvider::class,
    ])
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // The app is reachable only through cloudflared on 127.0.0.1 (D-172, D-200): trust the forwarded headers, so
        // request()->ip() is the visitor's address and the scheme is https.
        $middleware->trustProxies(at: '*');

        // One request id per request, for the audit log and the X-Request-Id response header (D-184).
        $middleware->prepend(AssignRequestId::class);

        // Resolve the school from the host on every request (D-165); unknown hosts get a neutral 404.
        $middleware->append(IdentifySchool::class);

        // Then the sign-in guard of the host: `web` on a school host, `platform` on a central host (D-206).
        $middleware->append(AuthContext::class);

        // Inertia pages and their shared props (D-140), then the account checks after sign-in (D-207): a deactivated
        // account is signed out, a temporary password must be changed and required two-step verification set up.
        $middleware->web(append: [
            HandleInertiaRequests::class,
            EnsureAccountActive::class,
            EnsurePasswordChanged::class,
            EnsureTwoFactorEnrolled::class,
        ]);

        // Guests go to the sign-in page of the host; signed-in accounts away from it to their home page.
        $middleware->redirectTo(
            guests: static fn (): string => route('masuk'),
            users: static fn (): string => Accounts::home(),
        );

        $middleware->alias([
            'school' => EnsureSchool::class,
            'central' => EnsureCentralHost::class,
            'locale' => SetPublicLocale::class,
            'lang' => ShareTranslations::class,
            'ssr' => EnableSsr::class,
            'account.active' => EnsureAccountActive::class,
            'account.password' => EnsurePasswordChanged::class,
            'account.two-factor' => EnsureTwoFactorEnrolled::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Unhandled exceptions to GlitchTip (D-198, D-222); nothing is sent without SENTRY_LARAVEL_DSN.
        Integration::handles($exceptions);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson(),
        );

        // School sites show their error pages in the school's look (Inertia page `Error`).
        $exceptions->respond(ErrorPage::respond(...));
    })
    ->booted(function (Application $app): void {
        // Server-side rendering only for routes with the `ssr` middleware (public pages, D-142). A slow or absent SSR
        // server never breaks a page: after `inertia.ssr.timeout` seconds it renders in the browser instead.
        $gateway = $app->make(HttpGateway::class);
        $gateway->disable(fn (): bool => config('inertia.ssr.enabled') !== true || ! EnableSsr::wanted(request()));
        $gateway->configureRequestUsing(function (PendingRequest $request): PendingRequest {
            $timeout = config('inertia.ssr.timeout');

            return is_numeric($timeout) ? $request->connectTimeout((float) $timeout) : $request;
        });
    })->create();
