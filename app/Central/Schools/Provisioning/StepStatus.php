<?php

declare(strict_types=1);

namespace App\Central\Schools\Provisioning;

use App\Support\Enums\HasValues;

/**
 * Status of one provisioning step (central `provisioning_steps.status`, D-219). The CHECK constraint is generated
 * from these values (EnumCheck); changing the list is a migration.
 */
enum StepStatus: string
{
    use HasValues;

    case Pending = 'pending';
    case Running = 'running';
    case Failed = 'failed';
    case Done = 'done';
}
