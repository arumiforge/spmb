<?php

declare(strict_types=1);

namespace App\Platform\Modules\Exceptions;

use RuntimeException;

/**
 * A module switch that is not possible. The message is friendly Indonesian and may be shown as it is.
 */
final class ModuleException extends RuntimeException
{
    public static function coreCannotBeOff(string $label): self
    {
        return new self("Fitur {$label} adalah fitur utama dan selalu menyala, jadi tidak bisa dimatikan.");
    }

    public static function unknown(string $key): self
    {
        return new self("Fitur \"{$key}\" tidak dikenal.");
    }
}
