<?php

declare(strict_types=1);

namespace App\Central\Billing\Lifecycle;

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\Attributes\UniqueFor;
use Illuminate\Support\Facades\Date;
use Spatie\Multitenancy\Jobs\NotTenantAware;

/**
 * One school's daily subscription tick (D-231) on the `maintenance` queue. It carries only the school id (and the
 * UTC day it was queued for, so it is unique per school per day); SchoolTick makes the school current only to read
 * its time zone and waves and leaves no school current behind.
 */
#[Timeout(120)]
#[Tries(3)]
#[UniqueFor(86400)]
final class TickSubscription implements NotTenantAware, ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public const string QUEUE = 'maintenance';

    public readonly string $day;

    public function __construct(public readonly string $schoolId, ?string $day = null)
    {
        $this->day = $day ?? Date::now()->utc()->toDateString();
        $this->onQueue(self::QUEUE);
    }

    public function uniqueId(): string
    {
        return $this->schoolId.':'.$this->day;
    }

    public function handle(SchoolTick $tick): void
    {
        $tick->run($this->schoolId);
    }
}
