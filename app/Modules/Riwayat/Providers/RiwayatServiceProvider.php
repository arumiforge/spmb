<?php

declare(strict_types=1);

namespace App\Modules\Riwayat\Providers;

use App\Platform\Modules\Contracts\GuideSection;
use App\Platform\Modules\Contracts\MenuItem;
use App\Platform\Modules\ModuleServiceProvider;
use App\Platform\Permissions\PermissionRegistry;

/**
 * Core module Riwayat (rewrite plan §13 R16; D-152, D-261): the school's change history for staff with `audit.view`
 * — every audited change of school data with readable before/after values (never raw JSON), and the registration
 * history of all applicants (R13's `registration_histories`) with filters. Read only. Routes in Routes/*.php under
 * `/admin/riwayat`.
 */
final class RiwayatServiceProvider extends ModuleServiceProvider
{
    public const string KEY = 'riwayat';

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return 'Riwayat';
    }

    public function isCore(): bool
    {
        return true;
    }

    public function permissions(): array
    {
        return ['audit.view' => resolve(PermissionRegistry::class)->label('audit.view')];
    }

    public function menu(): array
    {
        return [
            new MenuItem('riwayat', 'Riwayat perubahan', route: 'riwayat', permission: 'audit.view', icon: 'time-quarter-pass', order: 90),
            new MenuItem('riwayat-pendaftaran', 'Riwayat pendaftaran', route: 'riwayat.pendaftaran', permission: 'audit.view', icon: 'time-schedule', order: 91),
        ];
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
            new GuideSection('riwayat-perubahan', 'Riwayat perubahan', 'riwayat/perubahan', order: 90, permission: 'audit.view'),
        ];
    }
}
