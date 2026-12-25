<?php

declare(strict_types=1);

namespace App\Modules\Tes\Providers;

use App\Modules\Kartu\Contracts\CardAttendance;
use App\Modules\Pendaftaran\Applicant\Contracts\StatusSchedule;
use App\Modules\Pendaftaran\Applicant\Contracts\StatusScores;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Tes\Applicant\ApplicantSchedule;
use App\Modules\Tes\Applicant\ApplicantScores;
use App\Modules\Tes\Card\StaffCardAttendance;
use App\Modules\Tes\Observers\FreeSeatOnCancel;
use App\Platform\Modules\Contracts\GuideSection;
use App\Platform\Modules\Contracts\MenuItem;
use App\Platform\Modules\ModuleServiceProvider;
use App\Platform\Permissions\PermissionRegistry;
use Override;

/**
 * Optional module Tes (rewrite plan §13 R14/R15; D-059…D-064, D-151, D-256): rooms, the test calendar with holidays,
 * sessions and the session generator, automatic scheduling, one applicant's seat (also on the status page and the
 * card), the participant list, the scheduling history and, since R15a, attendance with its sheet and "Catat Hadir" on a
 * scanned card. R15b adds test scores (D-123, D-155, D-270…D-272): components, entry per session and approval. Every
 * file in Routes/ is loaded inside the module group (`web`, `school`, `module:tes`), so each page group keeps its own
 * route file.
 */
final class TesServiceProvider extends ModuleServiceProvider
{
    public const string KEY = 'tes';

    /** Rooms, calendar, sessions, generator, automatic scheduling and the settings (Admin Sekolah, Super Admin). */
    public const string MANAGE = 'tes.atur';

    /** Attendance, participant list, scheduling history and one applicant's seat (also Panitia and Petugas Tes). */
    public const string ATTEND = 'tes.kehadiran';

    /** Entering draft values per session (also Panitia and Petugas Tes; D-123, D-155). */
    public const string SCORE_ENTRY = 'nilai.input';

    /** Approving values and opening them again (Admin Sekolah, Super Admin). */
    public const string SCORE_APPROVAL = 'nilai.setujui';

    /** The components of the test per academic year (Admin Sekolah, Super Admin). */
    public const string SCORE_COMPONENTS = 'nilai.atur';

    /**
     * The status page and the registration card read the applicant's seat through StatusSchedule (D-062, D-259) and
     * the page the announced scores through StatusScores (D-273); the card check page shows staff the attendance through CardAttendance (D-151, D-268).
     */
    #[Override]
    public function register(): void
    {
        parent::register();

        $this->app->bind(StatusSchedule::class, ApplicantSchedule::class);
        $this->app->bind(StatusScores::class, ApplicantScores::class);
        $this->app->bind(CardAttendance::class, StaffCardAttendance::class);
    }

    /**
     * A cancelled or deleted registration frees its test seat (FreeSeatOnCancel; it checks the module per school).
     */
    public function boot(): void
    {
        Registration::observe(FreeSeatOnCancel::class);
    }

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return 'Tes Penempatan';
    }

    #[Override]
    public function permissions(): array
    {
        $registry = resolve(PermissionRegistry::class);

        return [
            self::MANAGE => $registry->label(self::MANAGE),
            self::ATTEND => $registry->label(self::ATTEND),
            self::SCORE_ENTRY => $registry->label(self::SCORE_ENTRY),
            self::SCORE_APPROVAL => $registry->label(self::SCORE_APPROVAL),
            self::SCORE_COMPONENTS => $registry->label(self::SCORE_COMPONENTS),
        ];
    }

    #[Override]
    public function menu(): array
    {
        return [
            new MenuItem('tes-kehadiran', 'Kehadiran Tes', route: 'tes.kehadiran', permission: self::ATTEND, icon: 'user-check', group: 'tes', order: 10),
            new MenuItem('tes-nilai', 'Isi Nilai', route: 'tes.nilai', permission: self::SCORE_ENTRY, icon: 'list-checks', group: 'tes', order: 12),
            new MenuItem('tes-persetujuan', 'Persetujuan Nilai', route: 'tes.nilai.persetujuan', permission: self::SCORE_APPROVAL, icon: 'circle-check', group: 'tes', order: 14),
            new MenuItem('tes-peserta', 'Peserta Tes', route: 'tes.peserta', permission: self::ATTEND, icon: 'user-multiple', group: 'tes', order: 20),
            new MenuItem('tes-penjadwalan', 'Penjadwalan', route: 'tes.penjadwalan', permission: self::MANAGE, icon: 'clipboard', group: 'tes', order: 30),
            new MenuItem('tes-sesi', 'Sesi Tes', route: 'tes.sesi', permission: self::MANAGE, icon: 'clock', group: 'tes', order: 40),
            new MenuItem('tes-kalender', 'Kalender Tes', route: 'tes.kalender', permission: self::MANAGE, icon: 'calendar', group: 'tes', order: 50),
            new MenuItem('tes-ruang', 'Ruang Tes', route: 'tes.ruang', permission: self::MANAGE, icon: 'door-01', group: 'tes', order: 60),
            new MenuItem('tes-riwayat-jadwal', 'Riwayat Jadwal', route: 'tes.riwayat-jadwal', permission: self::ATTEND, icon: 'inbox', group: 'tes', order: 70),
            new MenuItem('pengaturan-tes', 'Tes', route: 'pengaturan.tes', permission: self::MANAGE, icon: 'settings', group: 'pengaturan', order: 28),
            new MenuItem('pengaturan-nilai', 'Komponen Nilai', route: 'pengaturan.tes.nilai', permission: self::SCORE_COMPONENTS, icon: 'chart-column', group: 'pengaturan', order: 29),
        ];
    }

    public function guideSections(): array
    {
        // Pages live in app/Modules/Panduan/Guide/<page>.md (D-263); a permission hides a section from a role without it.
        return [
            new GuideSection('tes-pengaturan', 'Pengaturan tes', 'tes/pengaturan', order: 14, permission: self::MANAGE),
            new GuideSection('tes-komponen', 'Komponen nilai', 'tes/komponen', order: 15, permission: self::SCORE_COMPONENTS),
            new GuideSection('tes-kehadiran', 'Kehadiran tes', 'tes/kehadiran', order: 47, permission: self::ATTEND),
            new GuideSection('tes-nilai', 'Mengisi nilai tes', 'tes/nilai', order: 47, permission: self::SCORE_ENTRY),
            new GuideSection('tes-persetujuan', 'Menyetujui nilai tes', 'tes/persetujuan', order: 47, permission: self::SCORE_APPROVAL),
            new GuideSection('tes-peserta', 'Peserta dan jadwal tes', 'tes/peserta', order: 48, permission: self::ATTEND),
            new GuideSection('tes-jadwal', 'Menyiapkan sesi dan jadwal tes', 'tes/jadwal', order: 49, permission: self::MANAGE),
        ];
    }

    #[Override]
    public function routes(): void
    {
        $files = glob(__DIR__.'/../Routes/*.php') ?: [];
        sort($files);

        foreach ($files as $file) {
            require $file;
        }
    }
}
