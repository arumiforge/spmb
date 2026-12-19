<?php

declare(strict_types=1);

namespace App\Modules\Kartu\Providers;

use App\Modules\Kartu\Cards\KartuStatusCard;
use App\Modules\Pendaftaran\Applicant\Contracts\StatusCard;
use App\Platform\Modules\Contracts\GuideSection;
use App\Platform\Modules\Contracts\MenuItem;
use App\Platform\Modules\ModuleServiceProvider;
use App\Platform\Permissions\PermissionRegistry;
use Override;

/**
 * Optional module Kartu (rewrite plan §13 R12; D-035, D-247, D-248): the registration card with its QR code, the
 * public check page behind the code, the applicant's download from the status page, staff print and renew, and the
 * settings of the card and the status page. Routes live in Routes/public.php and Routes/staff.php.
 */
final class KartuServiceProvider extends ModuleServiceProvider
{
    public const string KEY = 'kartu';

    public const string PERMISSION = 'kartu.cetak';

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return 'Kartu Pendaftaran';
    }

    #[Override]
    public function register(): void
    {
        parent::register();

        $this->app->bind(StatusCard::class, KartuStatusCard::class);
    }

    #[Override]
    public function permissions(): array
    {
        return [self::PERMISSION => resolve(PermissionRegistry::class)->label(self::PERMISSION)];
    }

    #[Override]
    public function menu(): array
    {
        return [
            new MenuItem('pengaturan-kartu', 'Kartu dan halaman status', route: 'pengaturan.kartu', permission: 'pengaturan.pendaftaran', icon: 'id-card', group: 'pengaturan', order: 19),
        ];
    }

    #[Override]
    public function routes(): void
    {
        require __DIR__.'/../Routes/public.php';
        require __DIR__.'/../Routes/staff.php';
    }

    public function guideSections(): array
    {
        // Pages live in app/Modules/Panduan/Guide/<page>.md (D-263); a permission hides a section from a role without it.
        return [
            new GuideSection('kartu-pengaturan', 'Kartu dan halaman status', 'kartu/pengaturan', ['super-admin', 'admin-sekolah'], order: 12, permission: 'pengaturan.pendaftaran'),
            new GuideSection('kartu-cetak', 'Kartu pendaftaran', 'kartu/cetak', order: 46, permission: 'kartu.cetak'),
        ];
    }
}
