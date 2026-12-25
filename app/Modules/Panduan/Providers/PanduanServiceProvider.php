<?php

declare(strict_types=1);

namespace App\Modules\Panduan\Providers;

use App\Platform\Modules\Contracts\GuideSection;
use App\Platform\Modules\Contracts\MenuItem;
use App\Platform\Modules\ModuleServiceProvider;

/**
 * Core module Panduan (rewrite plan §13 R16; D-097, D-152, D-163, D-205, D-263): the staff guides per role inside the
 * dashboard (`/admin/panduan`, `/admin/panduan/<peran>`), built from the guide sections of the modules that are on
 * (Module::guideSections()) with an in-page search. Every signed-in staff member reads their own role's guide; Super
 * Admin reads all; another role's guide answers 404. No permission of its own. Routes in Routes/*.php.
 */
final class PanduanServiceProvider extends ModuleServiceProvider
{
    public const string KEY = 'panduan';

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return 'Panduan';
    }

    public function isCore(): bool
    {
        return true;
    }

    public function menu(): array
    {
        return [new MenuItem('panduan', 'Panduan', route: 'panduan', icon: 'help-circle', order: 99)];
    }

    public function routes(): void
    {
        foreach (glob(__DIR__.'/../Routes/*.php') ?: [] as $path) {
            require $path;
        }
    }

    public function guideSections(): array
    {
        // Pages live in app/Modules/Panduan/Guide/<page>.md (D-263); a permission hides a section from a role without it.
        return [
            new GuideSection('panduan-memakai', 'Memakai panduan', 'panduan/memakai', order: 95),
        ];
    }
}
