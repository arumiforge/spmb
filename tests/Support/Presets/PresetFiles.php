<?php

declare(strict_types=1);

namespace Tests\Support\Presets;

use Illuminate\Support\Facades\File;

/**
 * Preset files for tests: the fixtures in this folder, or a file written from an array for one test.
 */
final class PresetFiles
{
    /** Fixture that switches modules: on `contoh-satu` (with core `pengaturan`), so `contoh-dua` goes off. */
    public static function modules(): string
    {
        return __DIR__.'/modul/preset.json';
    }

    /**
     * Writes `$data` as JSON (or `$data` as is when a string) to a temporary preset file and returns its path.
     *
     * @param  array<string, mixed>|string  $data
     */
    public static function write(array|string $data, string $name = 'uji'): string
    {
        $directory = sys_get_temp_dir().'/spmb-presets/'.uniqid('', true).'/'.$name;
        File::ensureDirectoryExists($directory);
        $path = $directory.'/preset.json';
        File::put($path, is_string($data) ? $data : json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));

        return $path;
    }
}
