<?php

declare(strict_types=1);

namespace App\Central\Schools\Provisioning;

use App\Support\Enums\HasValues;

/**
 * Status of a provisioning run (central `provisioning_runs.status`, D-219). The CHECK constraint is generated from
 * these values (EnumCheck); changing the list is a migration.
 */
enum RunStatus: string
{
    use HasValues;

    case Pending = 'pending';
    case Running = 'running';
    case Failed = 'failed';
    case Done = 'done';

    /**
     * Whether the run is still going (the page keeps polling).
     */
    public function isOpen(): bool
    {
        return $this === self::Pending || $this === self::Running;
    }
}
