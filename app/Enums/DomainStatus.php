<?php

declare(strict_types=1);

namespace App\Enums;

use App\Support\Database\EnumCheck;
use App\Support\Enums\HasValues;

/**
 * Result of the last status check of a school's domain (central `domains.status`, D-166, D-220).
 * `pending`: not checked yet; `ok`: DNS resolves, HTTPS answers and the school is found; `failed`: one of those
 * failed. The database CHECK constraint is generated from these values (EnumCheck); changing the list is a migration.
 */
enum DomainStatus: string
{
    use HasValues;

    case Pending = 'pending';
    case Ok = 'ok';
    case Failed = 'failed';

    /**
     * SQL list for a CHECK constraint, e.g. `'pending', 'ok', 'failed'`.
     */
    public static function sqlList(): string
    {
        return EnumCheck::sqlList(self::class);
    }
}
