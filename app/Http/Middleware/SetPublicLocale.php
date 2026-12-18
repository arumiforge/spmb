<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Frontend\Locales;
use App\Http\Frontend\PublicRoute;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware `locale:<code>` on public pages (App\Http\Frontend\PublicRoute): sets the page language from
 * the URL prefix. A language the school has switched off sends the visitor to the Indonesian page (302).
 */
final class SetPublicLocale
{
    public function handle(Request $request, Closure $next, string $locale = Locales::DEFAULT): Response
    {
        if (! Locales::isEnabled($locale)) {
            return redirect()->to($this->indonesianUrl($request));
        }

        app()->setLocale($locale);
        $request->attributes->set(PublicRoute::ATTRIBUTE, true);

        /** @var Response */
        return $next($request);
    }

    private function indonesianUrl(Request $request): string
    {
        $route = $request->route();

        if ($route instanceof RoutingRoute && is_string($route->getName())) {
            $name = PublicRoute::baseName($route->getName());

            if (Route::has($name)) {
                return route($name, $route->parameters());
            }
        }

        return url('/');
    }
}
