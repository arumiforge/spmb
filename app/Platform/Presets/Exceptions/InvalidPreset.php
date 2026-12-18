<?php

declare(strict_types=1);

namespace App\Platform\Presets\Exceptions;

use RuntimeException;

/**
 * A preset file that cannot be read or does not fit the format, the settings catalogue or a school's plan. Shown only
 * to the Platform Admin on the console, so the message is English and names the file and the key.
 */
final class InvalidPreset extends RuntimeException
{
    public static function notFound(string $preset, string $looked): self
    {
        return new self("Preset [{$preset}] not found: no file at [{$looked}]. Use a name made of a-z, 0-9 and dashes, or a path to a preset JSON file.");
    }

    public static function in(string $file, string $problem): self
    {
        return new self("Preset file [{$file}]: {$problem}");
    }

    public static function key(string $file, string $key, string $problem): self
    {
        return new self("Preset file [{$file}], key [{$key}]: {$problem}");
    }
}
