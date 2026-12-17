<?php

declare(strict_types=1);

namespace Tests\Support\Jobs;

use App\Central\Models\School;
use App\Tenancy\Models\IsolationProbe;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * A queued job with no tenancy markers: school jobs are tenant-aware by default, so it must run for the school
 * that was current when it was dispatched.
 */
final class RecordIsolationProbe implements ShouldQueue
{
    use Queueable;

    /** @var list<string|null> slugs of the schools that were current while handle() ran */
    public static array $ranFor = [];

    public function __construct(public string $label) {}

    public function handle(): void
    {
        self::$ranFor[] = School::current()?->slug;

        IsolationProbe::query()->create(['label' => $this->label]);
    }
}
