<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Import;

use RuntimeException;

/**
 * A bundled reference list is missing, damaged or does not match its manifest: nothing is imported.
 */
final class InvalidBundle extends RuntimeException
{
    public static function because(string $dataset, string $reason): self
    {
        return new self(sprintf('The bundled list [%s] cannot be imported: %s', $dataset, $reason));
    }
}
