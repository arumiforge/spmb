<?php

declare(strict_types=1);

namespace App\Platform\Settings\Exceptions;

use RuntimeException;

/**
 * An environment variable that overrides a setting holds a value the setting's type does not accept. A server
 * configuration error: it fails loudly instead of being ignored.
 */
final class InvalidEnvironmentSetting extends RuntimeException
{
    public static function for(string $variable, string $key, string $reason): self
    {
        return new self("Environment variable [{$variable}] has an invalid value for setting [{$key}]: {$reason}");
    }
}
