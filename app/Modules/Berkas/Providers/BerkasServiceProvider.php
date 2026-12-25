<?php

declare(strict_types=1);

namespace App\Modules\Berkas\Providers;

use App\Modules\Berkas\Console\PruneCommand;
use App\Platform\Modules\Contracts\GuideSection;
use App\Platform\Modules\Contracts\MenuItem;
use App\Platform\Modules\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;

/**
 * Core module Berkas (rewrite plan §2.5, §13 R11; D-118, D-244): the upload service and private storage of applicant
 * documents (drafts and versions on the per-school disk) and the public download of document example files. The
 * staff queue comes in R13. Public routes live in Routes/public.php; `berkas:prune` cleans draft files daily.
 */
final class BerkasServiceProvider extends ModuleServiceProvider
{
    public const string KEY = 'berkas';

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return 'Berkas';
    }

    public function isCore(): bool
    {
        return true;
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([PruneCommand::class]);
        }
    }

    /**
     * The command visits every school where the module is on (ModuleScheduler), each with its own disk.
     */
    public function schedule(Schedule $schedule): void
    {
        $schedule->command(PruneCommand::class)
            ->name('berkas:prune')
            ->dailyAt('02:43')
            ->onOneServer()
            ->withoutOverlapping();
    }

    /**
     * The Berkas queue and the document actions on a registration (R13, D-253).
     *
     * @return array<string, string>
     */
    public function permissions(): array
    {
        return ['pendaftar.verifikasi' => 'Memeriksa berkas dan mencatat berkas kertas yang diterima'];
    }

    /** @return list<MenuItem> */
    public function menu(): array
    {
        return [
            new MenuItem('antrean-berkas', 'Periksa Berkas', route: 'antrean-berkas', permission: 'pendaftar.verifikasi', icon: 'file-verified', order: 21),
        ];
    }

    /**
     * Public routes (R11) and the staff routes under `/admin` (R13, Routes/staff.php).
     */
    public function routes(): void
    {
        $files = [__DIR__.'/../Routes/public.php', ...(glob(__DIR__.'/../Routes/staff*.php') ?: [])];

        foreach ($files as $path) {
            if (is_file($path)) {
                require $path;
            }
        }
    }

    public function guideSections(): array
    {
        // Pages live in app/Modules/Panduan/Guide/<page>.md (D-263); a permission hides a section from a role without it.
        return [
            new GuideSection('berkas-periksa', 'Periksa berkas', 'berkas/periksa', order: 45, permission: 'pendaftar.verifikasi'),
        ];
    }
}
