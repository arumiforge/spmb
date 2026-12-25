<?php

declare(strict_types=1);

namespace App\Modules\Statistik\Providers;

use App\Platform\Modules\Contracts\GuideSection;
use App\Platform\Modules\Contracts\MenuItem;
use App\Platform\Modules\ModuleServiceProvider;
use App\Platform\Permissions\PermissionRegistry;

/**
 * Optional module Statistik (rewrite plan §13 R16; D-111, D-152, D-262): counts of registrations by wave, class,
 * status, origin school and region, read with `laporan.view` and downloaded as CSV with `laporan.export`. Groups of one
 * or two never reach the browser ("< 3"); no personal data, no income or other D-126 data. Routes in Routes/*.php
 * under `/admin/statistik`.
 */
final class StatistikServiceProvider extends ModuleServiceProvider
{
    public const string KEY = 'statistik';

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return 'Statistik pendaftar';
    }

    public function permissions(): array
    {
        $registry = resolve(PermissionRegistry::class);

        return [
            'laporan.view' => $registry->label('laporan.view'),
            'laporan.export' => $registry->label('laporan.export'),
        ];
    }

    public function menu(): array
    {
        return [new MenuItem('statistik', 'Statistik pendaftar', route: 'statistik', permission: 'laporan.view', icon: 'chart-column', order: 50)];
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
            new GuideSection('statistik-pendaftar', 'Statistik pendaftar', 'statistik/pendaftar', order: 50, permission: 'laporan.view'),
        ];
    }
}
