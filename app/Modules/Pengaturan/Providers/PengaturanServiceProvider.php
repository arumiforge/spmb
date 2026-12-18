<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Providers;

use App\Modules\Pengaturan\Presets\AcademicYearsSection;
use App\Modules\Pengaturan\Presets\ClassesSection;
use App\Modules\Pengaturan\Presets\DocumentTypesSection;
use App\Modules\Pengaturan\Presets\StatementsSection;
use App\Modules\Pengaturan\Presets\WavesSection;
use App\Platform\Modules\Contracts\GuideSection;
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
    private const array ROUTE_FILES = ['sekolah', 'pendaftaran', 'sistem'];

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
        // Filled per area as the pages land (D-224); every item names the permission of its page.
        return [];
    }

    public function guideSections(): array
    {
        // Panduan (R20) writes the pages; the keys are reserved here.
        return [
            new GuideSection('pengaturan-sekolah', 'Identitas dan tampilan sekolah', 'pengaturan/sekolah', ['super-admin', 'admin-sekolah'], order: 10),
            new GuideSection('pengaturan-pendaftaran', 'Tahun ajaran, kelas, gelombang, dan berkas', 'pengaturan/pendaftaran', ['super-admin', 'admin-sekolah'], order: 11),
        ];
    }

    public function routes(): void
    {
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
     * class, waves and document types.
     */
    public function boot(PresetSections $sections): void
    {
        foreach ([AcademicYearsSection::class, ClassesSection::class, StatementsSection::class, WavesSection::class, DocumentTypesSection::class] as $section) {
            $sections->register($this->app->make($section));
        }
    }
}
