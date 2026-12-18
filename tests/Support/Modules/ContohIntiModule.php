<?php

declare(strict_types=1);

namespace Tests\Support\Modules;

use App\Platform\Modules\Contracts\MenuItem;
use App\Platform\Modules\ModuleServiceProvider;

/**
 * Test-only stand-in for a core module (its real provider arrives in a later stage).
 */
final class ContohIntiModule extends ModuleServiceProvider
{
    public function key(): string
    {
        return 'riwayat';
    }

    public function label(): string
    {
        return 'Riwayat';
    }

    public function isCore(): bool
    {
        return true;
    }

    public function menu(): array
    {
        return [new MenuItem('riwayat', 'Riwayat', order: 90)];
    }
}
