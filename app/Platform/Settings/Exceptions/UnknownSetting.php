<?php

declare(strict_types=1);

namespace App\Platform\Settings\Exceptions;

use App\Platform\Settings\Contracts\SettingScope;
use InvalidArgumentException;

/**
 * A key that is not in the settings catalogue, or not in the scope of the store that was asked. A programming
 * error, never shown to staff.
 */
final class UnknownSetting extends InvalidArgumentException
{
    public static function key(string $key): self
    {
        return new self("Unknown setting [{$key}]: add it to the settings catalogue (rewrite plan §5) first.");
    }

    public static function inScope(string $key, SettingScope $scope): self
    {
        return new self("Setting [{$key}] is not a {$scope->value} setting.");
    }
}
