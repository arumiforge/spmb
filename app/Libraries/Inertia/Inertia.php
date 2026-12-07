<?php

declare(strict_types=1);

namespace App\Libraries\Inertia;

use Closure;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Facade for controllers (plan 1.2):
 *
 *   return Inertia::render('Pendaftaran/Admin/Index', [
 *       'rows'    => fn () => $model->paginate(),        // evaluated only when sent
 *       'filters' => Inertia::optional(fn () => …),       // only on a partial reload that names it
 *   ], lang: ['Pendaftaran']);
 *
 * Page names map to files: 'App/Dashboard' → resources/js/pages/Dashboard.tsx,
 * '<Module>/<Page>' → app/Modules/<Module>/Pages/<Page>.tsx.
 */
final class Inertia
{
    /**
     * @param array<string, mixed> $props
     * @param list<string>         $lang
     * @param array<string, mixed> $viewData
     * @param bool                 $ssr      Server-side rendering for public pages (D-142)
     */
    public static function render(string $component, array $props = [], array $lang = [], array $viewData = [], bool $ssr = false): ResponseInterface
    {
        return service('inertia')->render($component, $props, $lang, $viewData, $ssr);
    }

    /**
     * @param array<string, mixed>|string $key
     */
    public static function share(array|string $key, mixed $value = null): void
    {
        service('inertia')->share($key, $value);
    }

    public static function optional(Closure $callback): OptionalProp
    {
        return new OptionalProp($callback);
    }

    public static function always(mixed $value): AlwaysProp
    {
        return new AlwaysProp($value);
    }

    public static function location(string $url): ResponseInterface
    {
        return service('inertia')->location($url);
    }

    public static function isInertiaRequest(): bool
    {
        return Factory::isInertiaRequest();
    }
}
