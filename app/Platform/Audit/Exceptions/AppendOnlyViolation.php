<?php

declare(strict_types=1);

namespace App\Platform\Audit\Exceptions;

use LogicException;

/**
 * An audit log row was about to be changed or removed. Audit logs are append-only (D-184): the database revokes
 * UPDATE/DELETE from the application role, and the models refuse it as well where the application owns the table.
 */
final class AppendOnlyViolation extends LogicException
{
    public static function for(string $table, string $operation): self
    {
        return new self("The [{$table}] table is append-only: [{$operation}] is not allowed.");
    }
}
