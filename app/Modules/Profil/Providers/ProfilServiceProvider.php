<?php

declare(strict_types=1);

namespace App\Modules\Profil\Providers;

use App\Platform\Modules\Contracts\GuideSection;
use App\Platform\Modules\ModuleServiceProvider;

/**
 * Core module Profil (R5): the signed-in account's own page "Profil saya" (`/profil`), linked from the account menu.
 *
 * Wiring: the page serves school staff on school hosts AND Platform Admins on the central host, where school modules
 * do not run (the module registry loads module routes with the `school` middleware only). So the routes are not
 * declared in routes() here: they live with the other own-account routes in app/Auth/routes.php (the `$signIn`
 * auth group, one copy per central host plus the named school copy) and point at this module's controllers. This
 * provider only reserves the module key (ModuleRegistry::CORE) and its guide section; it has no permissions (every
 * signed-in account has a profile) and no sidebar entry.
 */
final class ProfilServiceProvider extends ModuleServiceProvider
{
    public function key(): string
    {
        return 'profil';
    }

    public function label(): string
    {
        return 'Profil';
    }

    public function isCore(): bool
    {
        return true;
    }

    public function guideSections(): array
    {
        // Pages live in app/Modules/Panduan/Guide/<page>.md (D-263); a permission hides a section from a role without it.
        return [
            new GuideSection('profil', 'Profil dan keamanan akun', 'profil', order: 10),
        ];
    }
}
