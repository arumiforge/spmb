<?php

declare(strict_types=1);

namespace App\Modules\Berkas\Console;

use App\Central\Models\School;
use App\Modules\Berkas\Providers\BerkasServiceProvider;
use App\Modules\Berkas\Uploads\DraftFilePruner;
use App\Platform\Modules\ModuleScheduler;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

/**
 * Deletes draft upload files no row names, and upload rows whose draft is gone (D-244), in every active school (or
 * the given slugs), each with its own disk and database. Scheduled daily by BerkasServiceProvider. A school that
 * fails is reported and the others continue.
 */
#[Signature('berkas:prune {slug?* : Only these schools}')]
#[Description('Delete orphan draft upload files of every school')]
final class PruneCommand extends Command
{
    public function handle(ModuleScheduler $schools): int
    {
        /** @var list<string> $slugs */
        $slugs = (array) $this->argument('slug');
        $failed = 0;

        $schools->eachSchool(BerkasServiceProvider::KEY, function (School $school) use ($slugs, &$failed): void {
            if ($slugs !== [] && ! in_array($school->slug, $slugs, true)) {
                return;
            }

            try {
                $result = resolve(DraftFilePruner::class)->prune();
                $this->line(sprintf('<info>pruned</info> %s: %d file(s), %d row(s)', $school->slug, $result['files'], $result['rows']));
            } catch (Throwable $exception) {
                $failed++;
                report($exception);
                $this->error("failed {$school->slug}: {$exception->getMessage()}");
            }
        });

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
