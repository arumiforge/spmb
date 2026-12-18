<?php

declare(strict_types=1);

namespace App\Platform\Modules;

use Illuminate\Support\ServiceProvider;

/**
 * Wiring of the platform modules component (R2). Bindings and listeners are added by the component's own work.
 */
final class ModulesServiceProvider extends ServiceProvider
{
    public function register(): void {}
}
