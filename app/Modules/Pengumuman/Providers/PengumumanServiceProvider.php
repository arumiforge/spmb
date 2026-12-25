<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Providers;

use App\Modules\Pendaftaran\Applicant\Contracts\StatusResult;
use App\Modules\Pengumuman\Applicant\ApplicantResult;
use App\Modules\Pengumuman\Console\PublishDueCommand;
use App\Modules\Pengumuman\Publik\VisibleAnnouncements;
use App\Modules\Situs\Contracts\AnnouncementPages;
use App\Platform\Modules\Contracts\GuideSection;
use App\Platform\Modules\Contracts\MenuItem;
use App\Platform\Modules\ModuleServiceProvider;
use App\Platform\Permissions\PermissionRegistry;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Route;
use Override;

/**
 * Optional module Pengumuman (rewrite plan §13 R17; D-156, D-273…D-276): announcements with approval and a publish
 * time, the public page /pengumuman, and selection results that an applicant sees on Cek Status through a visible
 * announcement. Every file in Routes/ is loaded inside the module group (`web`, `school`, `module:pengumuman`), so
 * each page group keeps its own route file.
 */
final class PengumumanServiceProvider extends ModuleServiceProvider
{
    public const string KEY = 'pengumuman';

    /** Writing announcements and reading the results list; a role without the next permission only prepares. */
    public const string MANAGE = 'pengumuman.kelola';

    /** Approving and publishing, and everything that changes a result or an outcome (Admin Sekolah, Super Admin). */
    public const string APPROVE = 'pengumuman.setujui';

    /** Base route names of the public pages (PublicRoute adds `en.` and `ar.`). */
    public const string PUBLIC_LIST = 'pengumuman.publik';

    public const string PUBLIC_DETAIL = 'pengumuman.publik.baca';

    /** Cek Status reads the applicant's result through StatusResult; the public menu and sitemap ask AnnouncementPages. */
    #[Override]
    public function register(): void
    {
        parent::register();

        $this->app->bind(StatusResult::class, ApplicantResult::class);
        $this->app->bind(AnnouncementPages::class, VisibleAnnouncements::class);
    }

    public function boot(): void
    {
        $this->commands([PublishDueCommand::class]);
    }

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return 'Pengumuman';
    }

    #[Override]
    public function permissions(): array
    {
        $registry = resolve(PermissionRegistry::class);

        return [
            self::MANAGE => $registry->label(self::MANAGE),
            self::APPROVE => $registry->label(self::APPROVE),
        ];
    }

    #[Override]
    public function menu(): array
    {
        return [
            new MenuItem('pengumuman', 'Pengumuman', route: 'pengumuman.daftar', permission: self::MANAGE, icon: 'megaphone', group: 'pengumuman', order: 10),
            new MenuItem('hasil-seleksi', 'Hasil Seleksi', route: 'hasil-seleksi', permission: self::MANAGE, icon: 'list-checks', group: 'pengumuman', order: 20),
            new MenuItem('pengaturan-hasil-seleksi', 'Hasil Seleksi', route: 'pengaturan.hasil-seleksi', permission: self::APPROVE, icon: 'settings', group: 'pengaturan', order: 30),
        ];
    }

    #[Override]
    public function guideSections(): array
    {
        // Pages live in app/Modules/Panduan/Guide/<page>.md (D-263).
        return [
            new GuideSection('pengaturan-hasil-seleksi', 'Mengatur pilihan hasil seleksi', 'pengumuman/pengaturan-hasil', order: 16, permission: self::APPROVE),
            new GuideSection('pengumuman', 'Pengumuman', 'pengumuman/pengumuman', order: 50, permission: self::MANAGE),
            new GuideSection('hasil-seleksi', 'Menetapkan hasil seleksi', 'pengumuman/hasil-seleksi', order: 51, permission: self::MANAGE),
        ];
    }

    #[Override]
    public function routes(): void
    {
        $files = glob(__DIR__.'/../Routes/*.php');
        $files = $files === false ? [] : $files;
        sort($files);

        foreach ($files as $file) {
            require $file;
        }
    }

    #[Override]
    public function schedule(Schedule $schedule): void
    {
        $schedule->command(PublishDueCommand::class)->name('pengumuman-publish-due')->hourly()->onOneServer()->withoutOverlapping();
    }
}
