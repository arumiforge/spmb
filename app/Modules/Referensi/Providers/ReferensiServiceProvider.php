<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Providers;

use App\Modules\Referensi\Console\ImportCommand;
use App\Platform\Modules\Contracts\GuideSection;
use App\Platform\Modules\Contracts\MenuItem;
use App\Platform\Modules\ModuleServiceProvider;

/**
 * Referensi (rewrite plan §6.3, §13 R6; D-057, D-058, D-111, D-211…D-214): the shared reference database (regions,
 * SD/MI from the bundled lists, imported by `php artisan referensi:import`), public lookups for forms (origin school,
 * region) and the school's own list of origin schools.
 *
 * School routes live in Routes/{admin,public}.php and load behind the module gate (ModuleRegistry); the platform page
 * on the central hosts is registered in boot().
 */
final class ReferensiServiceProvider extends ModuleServiceProvider
{
    public const string KEY = 'referensi';

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return 'Referensi';
    }

    public function permissions(): array
    {
        return ['referensi.kelola' => 'Mengelola daftar sekolah asal dan mengimpor data sekolah'];
    }

    public function menu(): array
    {
        return [
            new MenuItem('referensi', 'Sekolah Asal', 'referensi.sekolah.index', 'referensi.kelola', group: 'pengaturan', order: 60),
        ];
    }

    public function guideSections(): array
    {
        return [
            new GuideSection('referensi-sekolah-asal', 'Daftar sekolah asal', 'referensi/admin-sekolah', ['admin-sekolah'], order: 60),
        ];
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([ImportCommand::class]);
        }
    }

    public function routes(): void
    {
        foreach (['admin', 'public'] as $file) {
            $path = __DIR__.'/../Routes/'.$file.'.php';

            if (is_file($path)) {
                require $path;
            }
        }
    }
}
