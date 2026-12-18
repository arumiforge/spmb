<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Exceptions;

use LogicException;

/**
 * The reference database is read-only for the application (D-211): only `php artisan referensi:import` writes it,
 * through the `reference_owner` connection.
 */
final class ReferenceIsReadOnly extends LogicException
{
    public static function for(string $table, string $operation): self
    {
        return new self(sprintf('The reference table [%s] is read-only for the application (%s refused).', $table, $operation));
    }
}
