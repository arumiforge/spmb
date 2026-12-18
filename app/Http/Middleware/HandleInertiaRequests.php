<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Frontend\SharedProps;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;
use Override;

/**
 * Inertia server side (D-140): the root view `app` and the shared props of every page. Their contract is
 * App\Http\Data\SharedPropsData (written to resources/js/types/generated.d.ts). Each prop is a closure, so it is
 * worked out when the page renders, after the route middleware has set the language. One-time messages travel as
 * Inertia flash data (`Inertia::flash()`, top-level `flash` of the page), not as a shared prop.
 */
final class HandleInertiaRequests extends Middleware
{
    /** @var string */
    #[Override]
    protected $rootView = 'app';

    /**
     * @return array<string, mixed>
     */
    #[Override]
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            ...SharedProps::closures($request),
        ];
    }

    /** The Inertia factory is a singleton: drop this request's shared props, so none reach the next one (Octane). */
    public function terminate(): void
    {
        Inertia::flushShared();
    }
}
