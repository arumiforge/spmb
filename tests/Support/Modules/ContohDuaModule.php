<?php

declare(strict_types=1);

namespace Tests\Support\Modules;

use App\Platform\Modules\Contracts\GuideSection;
use App\Platform\Modules\Contracts\MenuItem;
use App\Platform\Modules\ModuleServiceProvider;
use Illuminate\Support\Facades\Route;

/**
 * Second test-only module, so tests can show one module on and the other off.
 */
final class ContohDuaModule extends ModuleServiceProvider
{
    public function key(): string
    {
        return 'contoh-dua';
    }

    public function label(): string
    {
        return 'Contoh Dua';
    }

    public function menu(): array
    {
        return [new MenuItem('contoh-dua', 'Contoh Dua', 'contoh-dua.index', order: 10)];
    }

    public function guideSections(): array
    {
        return [new GuideSection('contoh-dua', 'Contoh Dua', 'contoh-dua/panitia', order: 10)];
    }

    public function routes(): void
    {
        Route::get('/contoh-dua', static fn (): string => 'dua')->name('contoh-dua.index');
    }
}
