<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Platform\Presets\ClientPresetConverter;
use App\Platform\Presets\Exceptions\InvalidPreset;
use App\Platform\Presets\PresetLoader;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Builds a client preset (D-225) from `clients/<dir>/setup.json` and `clients/<dir>/branding/branding.json` into
 * `database/presets/<name>/` (preset.json and the branding images in assets/), then loads it to check it. Running it
 * again on the same folder gives the same files. Output is for the Platform Admin (English).
 */
#[Signature('spmb:preset:from-client {dir : Folder under clients/} {name : Preset name (a-z, 0-9 and dashes)} {--clients= : Folder that holds the client folders (default: clients/)} {--presets= : Folder that holds the presets (default: database/presets/)}')]
#[Description('Build a preset from a client folder (setup.json and branding)')]
final class PresetFromClientCommand extends Command
{
    public function handle(ClientPresetConverter $converter, PresetLoader $loader): int
    {
        $dir = (string) $this->argument('dir');
        $name = (string) $this->argument('name');
        $clients = $this->option('clients');
        $presets = $this->option('presets');
        $clients = is_string($clients) && $clients !== '' ? rtrim($clients, '/') : base_path('clients');
        $presets = is_string($presets) && $presets !== '' ? rtrim($presets, '/') : PresetLoader::directory();

        if (preg_match(ClientPresetConverter::DIR_FORMAT, $dir) !== 1 || ! is_dir($clients.'/'.$dir)) {
            $this->error("Client folder [{$dir}] not found in [{$clients}].");

            return self::FAILURE;
        }

        if (preg_match(PresetLoader::NAME_FORMAT, $name) !== 1) {
            $this->error("Preset name [{$name}] must be made of a-z, 0-9 and dashes.");

            return self::FAILURE;
        }

        try {
            $written = $converter->write($clients.'/'.$dir, $dir, $presets.'/'.$name);
            $preset = $loader->load($written[0]);
        } catch (InvalidPreset $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Preset [{$name}] built from clients/{$dir}: ".count($preset->settings).' settings, '.count($preset->assets).' images.');

        foreach ($preset->sectionCounts() as $section => $count) {
            $this->line("  {$section}: {$count}");
        }

        return self::SUCCESS;
    }
}
