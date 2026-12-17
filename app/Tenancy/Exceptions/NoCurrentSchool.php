<?php

declare(strict_types=1);

namespace App\Tenancy\Exceptions;

use RuntimeException;

/**
 * School data was requested (the `tenant` connection) while no school is current.
 */
final class NoCurrentSchool extends RuntimeException
{
    public static function forConnection(string $connection): self
    {
        return new self("No school is current: the [{$connection}] connection cannot be used.");
    }
}
