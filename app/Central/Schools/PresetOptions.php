<?php

declare(strict_types=1);

namespace App\Central\Schools;

use App\Platform\Presets\PresetLoader;

/**
 * The presets the wizard offers: every `database/presets/<name>/preset.json` (read only, D-186).
 */
final class PresetOptions
{
    /**
     * @return list<string>
     */
    public static function names(): array
    {
        $files = glob(PresetLoader::directory().DIRECTORY_SEPARATOR.'*'.DIRECTORY_SEPARATOR.'preset.json') ?: [];

        $names = array_values(array_filter(
            array_map(static fn (string $file): string => basename(dirname($file)), $files),
            static fn (string $name): bool => preg_match(PresetLoader::NAME_FORMAT, $name) === 1,
        ));
        sort($names);

        return $names;
    }
}
