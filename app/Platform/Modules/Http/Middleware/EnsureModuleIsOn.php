<?php

declare(strict_types=1);

namespace App\Platform\Modules\Http\Middleware;

use App\Platform\Modules\ModuleManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware `module:<key>` (D-147, D-185): a module that is off for the current school has no routes, so
 * its pages answer 404. The module registry wraps every module's routes in it.
 */
final readonly class EnsureModuleIsOn
{
    public function __construct(private ModuleManager $modules) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $module): Response
    {
        abort_unless($this->modules->isEnabled($module), Response::HTTP_NOT_FOUND);

        return $next($request);
    }
}
