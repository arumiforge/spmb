<?php

declare(strict_types=1);

namespace App\Platform\Settings;

use Illuminate\Support\ServiceProvider;

/**
 * Wiring of the platform settings component (R2). Bindings and listeners are added by the component's own work.
 */
final class SettingsServiceProvider extends ServiceProvider
{
    public function register(): void {}
}
