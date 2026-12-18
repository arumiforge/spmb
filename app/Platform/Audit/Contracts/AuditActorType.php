<?php

declare(strict_types=1);

namespace App\Platform\Audit\Contracts;

/**
 * Who made a change: a school user, a platform user (Arumi Studios staff), the system (scheduled or queued work
 * without a person) or a console command.
 */
enum AuditActorType: string
{
    case User = 'user';
    case PlatformUser = 'platform_user';
    case System = 'system';
    case Console = 'console';
}
