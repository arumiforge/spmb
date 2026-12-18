<?php

declare(strict_types=1);

namespace App\Enums;

use App\Support\Database\EnumCheck;
use App\Support\Enums\HasValues;

/**
 * Lifecycle of a school on the platform (central `schools.status`, D-165). A new school is `provisioning` until every
 * provisioning step is done (D-219), then `active`.
 * The database CHECK constraint is generated from these values (EnumCheck); changing the list is a migration.
 */
enum SchoolStatus: string
{
    use HasValues;

    case Provisioning = 'provisioning';
    case Active = 'active';
    case Suspended = 'suspended';
    case Archived = 'archived';

    /**
     * SQL list for a CHECK constraint, e.g. `'provisioning', 'active', 'suspended', 'archived'`.
     */
    public static function sqlList(): string
    {
        return EnumCheck::sqlList(self::class);
    }
}
