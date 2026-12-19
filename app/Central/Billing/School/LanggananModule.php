<?php

declare(strict_types=1);

namespace App\Central\Billing\School;

use App\Platform\Modules\Contracts\MenuItem;
use App\Platform\Modules\ModuleServiceProvider;
use App\Platform\Permissions\PermissionRegistry;

/**
 * Core module `langganan` (D-230): the school Super Admin's page about the school's own subscription — plan, last
 * day, invoices, payments and proof upload. The data is central (App\Central\Billing); the page runs on the school
 * host for `sistem.langganan` (Super Admin only). Registered by BillingServiceProvider.
 */
final class LanggananModule extends ModuleServiceProvider
{
    public function key(): string
    {
        return 'langganan';
    }

    public function label(): string
    {
        return 'Langganan';
    }

    public function isCore(): bool
    {
        return true;
    }

    public function permissions(): array
    {
        return ['sistem.langganan' => resolve(PermissionRegistry::class)->label('sistem.langganan')];
    }

    public function menu(): array
    {
        return [
            new MenuItem('langganan', 'Langganan', route: 'langganan', permission: 'sistem.langganan', icon: 'wallet', group: 'pengaturan', order: 60),
        ];
    }

    public function routes(): void
    {
        foreach (glob(__DIR__.'/Routes/*.php') ?: [] as $file) {
            require $file;
        }
    }
}
