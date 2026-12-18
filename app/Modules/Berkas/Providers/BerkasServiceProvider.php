<?php

declare(strict_types=1);

namespace App\Modules\Berkas\Providers;

use App\Modules\Berkas\Console\PruneCommand;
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

    public function routes(): void
    {
        $path = __DIR__.'/../Routes/public.php';

        if (is_file($path)) {
            require $path;
        }
    }
}
