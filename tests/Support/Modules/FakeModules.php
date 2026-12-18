<?php

declare(strict_types=1);

namespace Tests\Support\Modules;

use App\Platform\Modules\ModuleRegistry;
use Illuminate\Routing\Router;

/**
 * Registers the test-only modules in the running application, as a module provider would at boot.
 */
final class FakeModules
{
    public static function register(): void
    {
        app()->register(ContohSatuModule::class);
        app()->register(ContohDuaModule::class);
        app()->register(ContohIntiModule::class);

        resolve(ModuleRegistry::class)->boot(resolve(Router::class));
    }
}
