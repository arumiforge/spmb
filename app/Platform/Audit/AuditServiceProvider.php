<?php

declare(strict_types=1);

namespace App\Platform\Audit;

use Illuminate\Support\ServiceProvider;

/**
 * Wiring of the platform audit component (R2). Bindings and listeners are added by the component's own work.
 */
final class AuditServiceProvider extends ServiceProvider
{
    public function register(): void {}
}
