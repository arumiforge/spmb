<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Providers;

use App\Modules\Pengaturan\Checklist\PengaturanItems;
use App\Modules\Pengaturan\Checklist\SetupChecklist;
use App\Modules\Pengaturan\Http\Controllers\AsetMerekController;
use App\Modules\Pengaturan\Presets\AcademicYearsSection;
use App\Modules\Pengaturan\Presets\ClassesSection;
use App\Modules\Pengaturan\Presets\DocumentTypesSection;
use App\Modules\Pengaturan\Presets\FlowsSection;
use App\Modules\Pengaturan\Presets\FormSection;
use App\Modules\Pengaturan\Presets\StatementsSection;
use App\Modules\Pengaturan\Presets\WavesSection;
use App\Platform\Modules\Contracts\GuideSection;
use App\Platform\Modules\Contracts\MenuItem;
use App\Platform\Modules\ModuleServiceProvider;
use App\Platform\Permissions\PermissionRegistry;
use App\Platform\Presets\PresetSections;
use Illuminate\Support\Facades\Route;

/**
 * Core module Pengaturan (rewrite plan §5.3, §13 R8; D-169, D-203, D-224…D-228): the school's settings pages under
 * `/pengaturan` — identity, branding, languages and time zone (`pengaturan.sekolah`); academic years, classes and
 * statements, waves, registration number, document types, form and flows (`pengaturan.pendaftaran`); technical
 * settings and PDF engines (`sistem.pengaturan`); module switches within the plan (`sistem.modul`).
 *
 * Each area has its own route file in Routes/ (sekolah, pendaftaran, sistem) and its own language file
 * (`lang/<locale>/Pengaturan<Area>.php`); shared words live in `lang/<locale>/Pengaturan.php`. Every page is for
 * signed-in staff (`auth:web`) and checks its permission; every change is audited (settings store or model audit).
 */
final class PengaturanServiceProvider extends ModuleServiceProvider
{
    public const string KEY = 'pengaturan';

    /** Route files of the areas, loaded in this order. */
    private const array ROUTE_FILES = ['sekolah', 'pendaftaran', 'pendaftaran-nomor-dokumen', 'pendaftaran-formulir', 'sistem'];

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return 'Pengaturan';
    }

    public function isCore(): bool
    {
        return true;
    }

    public function permissions(): array
    {
        $registry = resolve(PermissionRegistry::class);
        $keys = ['pengaturan.sekolah', 'pengaturan.pendaftaran', 'sistem.pengaturan', 'sistem.modul'];

        return array_combine($keys, array_map($registry->label(...), $keys));
    }

    public function menu(): array
    {
        // Filled per area as the pages land (D-224); every item names the permission of its page. The sidebar is
        // flat, so each page has its own entry.
        return [
            new MenuItem('pengaturan-sekolah', 'Identitas sekolah', route: 'pengaturan.sekolah', permission: 'pengaturan.sekolah', icon: 'school', group: 'pengaturan', order: 10),
            new MenuItem('pengaturan-tampilan', 'Tampilan', route: 'pengaturan.tampilan', permission: 'pengaturan.sekolah', icon: 'app-window', group: 'pengaturan', order: 11),
            new MenuItem('pengaturan-bahasa-waktu', 'Bahasa dan waktu', route: 'pengaturan.bahasa-waktu', permission: 'pengaturan.sekolah', icon: 'clock', group: 'pengaturan', order: 12),
            new MenuItem('pengaturan-sistem', 'Sistem', route: 'pengaturan.sistem', permission: 'sistem.pengaturan', icon: 'settings', group: 'pengaturan', order: 40),
            new MenuItem('pengaturan-pdf', 'PDF', route: 'pengaturan.pdf', permission: 'sistem.pengaturan', icon: 'file-text', group: 'pengaturan', order: 41),
            new MenuItem('pengaturan-modul', 'Fitur', route: 'pengaturan.modul', permission: 'sistem.modul', icon: 'grid', group: 'pengaturan', order: 42),
            new MenuItem('pengaturan-tahun-ajaran', 'Tahun ajaran', route: 'pengaturan.tahun-ajaran', permission: 'pengaturan.pendaftaran', icon: 'calendar', group: 'pengaturan', order: 13),
            new MenuItem('pengaturan-kelas', 'Kelas dan pernyataan', route: 'pengaturan.kelas', permission: 'pengaturan.pendaftaran', icon: 'list-checks', group: 'pengaturan', order: 14),
            new MenuItem('pengaturan-gelombang', 'Gelombang pendaftaran', route: 'pengaturan.gelombang', permission: 'pengaturan.pendaftaran', icon: 'calendar-days', group: 'pengaturan', order: 15),
            new MenuItem('pengaturan-nomor-pendaftaran', 'Nomor pendaftaran', route: 'pengaturan.nomor-pendaftaran', permission: 'pengaturan.pendaftaran', icon: 'id-card', group: 'pengaturan', order: 16),
            new MenuItem('pengaturan-jenis-dokumen', 'Jenis berkas', route: 'pengaturan.jenis-dokumen', permission: 'pengaturan.pendaftaran', icon: 'file', group: 'pengaturan', order: 17),
            new MenuItem('pengaturan-formulir', 'Formulir pendaftaran', route: 'pengaturan.formulir', permission: 'pengaturan.pendaftaran', icon: 'clipboard', group: 'pengaturan', order: 18),
            new MenuItem('pengaturan-alur', 'Alur pendaftaran', route: 'pengaturan.alur', permission: 'pengaturan.pendaftaran', icon: 'chart-line', group: 'pengaturan', order: 19),
        ];
    }

    public function guideSections(): array
    {
        // Pages live in app/Modules/Panduan/Guide/<page>.md (D-263); a permission hides a section from a role without it.
        return [
            new GuideSection('pengaturan-sekolah', 'Identitas dan tampilan sekolah', 'pengaturan/sekolah', ['super-admin', 'admin-sekolah'], order: 10, permission: 'pengaturan.sekolah'),
            new GuideSection('pengaturan-pendaftaran', 'Tahun ajaran, kelas, gelombang, dan formulir', 'pengaturan/pendaftaran', ['super-admin', 'admin-sekolah'], order: 11, permission: 'pengaturan.pendaftaran'),
            new GuideSection('pengaturan-sistem', 'Fitur dan sistem', 'pengaturan/sistem', ['super-admin'], order: 13, permission: 'sistem.modul'),
        ];
    }

    public function routes(): void
    {
        // Uploaded logos, icons and photos of the current school (D-224): public, because the public pages, the
        // sign-in page and browsers (favicon, share image) show them without an account.
        Route::get('aset/merek/{file}', AsetMerekController::class)
            ->where('file', '[A-Za-z0-9_-]+\.(?:png|jpe?g|webp)')
            ->name('aset.merek');

        Route::middleware(['auth:web'])->prefix('pengaturan')->name('pengaturan.')->group(static function (): void {
            foreach (self::ROUTE_FILES as $file) {
                $path = __DIR__.'/../Routes/'.$file.'.php';

                if (is_file($path)) {
                    require $path;
                }
            }
        });
    }

    /**
     * Preset sections of the R8 tables (D-225): academic years, classes with their statements, statements for every
     * class, waves, document types, the form and the flows.
     */
    public function boot(PresetSections $sections): void
    {
        foreach ([AcademicYearsSection::class, ClassesSection::class, StatementsSection::class, WavesSection::class, DocumentTypesSection::class, FormSection::class, FlowsSection::class] as $section) {
            $sections->register($this->app->make($section));
        }

        // Setup checklist on the school dashboard (D-227).
        PengaturanItems::register($this->app->make(SetupChecklist::class));
    }
}
