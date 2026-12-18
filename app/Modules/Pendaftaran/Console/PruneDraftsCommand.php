<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Console;

use App\Central\Models\School;
use App\Modules\Pendaftaran\Drafts\DraftPruner;
use App\Modules\Pendaftaran\Providers\PendaftaranServiceProvider;
use App\Platform\Modules\ModuleScheduler;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Deletes form drafts that expired longer ago than `registration.draft_retention_hours`, with their uploaded files
 * (D-241). Runs for the current school when one is set, otherwise for every active school. Scheduled hourly by
 * PendaftaranServiceProvider. Output is for operators (English).
 */
#[Signature('pendaftaran:drafts:prune')]
#[Description('Delete expired registration form drafts and their uploaded files')]
final class PruneDraftsCommand extends Command
{
    public function handle(ModuleScheduler $scheduler): int
    {
        $total = 0;

        if (School::current() instanceof School) {
            $total = resolve(DraftPruner::class)->prune();
        } else {
            $scheduler->eachSchool(PendaftaranServiceProvider::KEY, function (School $school) use (&$total): void {
                $deleted = resolve(DraftPruner::class)->prune();
                $total += $deleted;

                if ($deleted > 0) {
                    $this->line(sprintf('%s: %d draft(s) deleted.', $school->slug, $deleted));
                }
            });
        }

        $this->info(sprintf('%d expired draft(s) deleted.', $total));

        return self::SUCCESS;
    }
}
