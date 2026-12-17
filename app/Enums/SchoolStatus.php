<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Lifecycle of a school on the platform (central `schools.status`, D-165).
 * The database CHECK constraint is generated from these values; changing the list is a migration.
 */
enum SchoolStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Archived = 'archived';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }

    /**
     * SQL list for a CHECK constraint, e.g. `'active', 'suspended', 'archived'`.
     */
    public static function sqlList(): string
    {
        return implode(', ', array_map(static fn (string $value): string => "'".$value."'", self::values()));
    }
}
