<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Console;

use App\Central\Models\School;
use App\Modules\Pengumuman\Announcements\Publisher;
use App\Modules\Pengumuman\Providers\PengumumanServiceProvider;
use App\Platform\Modules\ModuleScheduler;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Marks announcements whose publish time has passed, with their approved results (D-156). They are readable from that
 * time on even before this ran. Runs for the current school when one is set, otherwise for every active school.
 * Scheduled hourly by PengumumanServiceProvider. Output is for operators (English).
 */
#[Signature('pengumuman:publish-due')]
#[Description('Mark announcements and selection results whose publish time has passed')]
final class PublishDueCommand extends Command
{
    public function handle(ModuleScheduler $scheduler): int
    {
        $total = ['announcements' => 0, 'results' => 0];

        if (School::current() instanceof School) {
            $total = resolve(Publisher::class)->publishDue();
        } else {
            $scheduler->eachSchool(PengumumanServiceProvider::KEY, static function () use (&$total): void {
                $done = resolve(Publisher::class)->publishDue();
                $total['announcements'] += $done['announcements'];
                $total['results'] += $done['results'];
            });
        }

        $this->info(sprintf('%d announcement(s) and %d result(s) marked as published.', $total['announcements'], $total['results']));

        return self::SUCCESS;
    }
}
