<?php

declare(strict_types=1);

namespace App\Modules\Tes\Scheduling;

use App\Central\Models\School;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\Attributes\UniqueFor;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Throwable;

/**
 * Runs automatic test scheduling (AutoScheduler::apply) for the school that dispatched it (queued jobs are tenant
 * aware). One run per school at a time: unique while queued and locked while running; a second request meanwhile is
 * dropped. The counts of the run are kept in LastRun for the page.
 */
#[Tries(1)]
#[UniqueFor(900)]
final class AllocateTestSeats implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public readonly string $schoolId;

    public function __construct(
        public readonly int $academicYearId,
        public readonly ?int $waveId,
        public readonly string $fromDate,
    ) {
        $this->schoolId = School::current()->id ?? '';
    }

    public function uniqueId(): string
    {
        return 'tes-penjadwalan-'.$this->schoolId;
    }

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        // The lock goes through the school's cache prefix, so it is per school.
        return [new WithoutOverlapping('tes-penjadwalan-'.$this->schoolId)->dontRelease()->expireAfter(900)];
    }

    public function handle(AutoScheduler $scheduler): void
    {
        $school = School::current();

        if (! $school instanceof School || $school->id !== $this->schoolId) {
            return;
        }

        $result = $scheduler->apply($this->academicYearId, $this->waveId, $this->fromDate);
        LastRun::finish(LastRun::DONE, $result['placed'], $result['left_over']);
    }

    public function failed(?Throwable $exception): void
    {
        LastRun::finish(LastRun::FAILED);
    }
}
