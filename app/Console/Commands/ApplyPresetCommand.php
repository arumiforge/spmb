<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Central\Models\School;
use App\Platform\Presets\Exceptions\InvalidPreset;
use App\Platform\Presets\PresetApplier;
use App\Platform\Presets\PresetLoader;
use App\Platform\Presets\PresetResult;
use App\Platform\Presets\PresetSections;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Applies a preset (D-186) to one or more schools. The preset is checked against the catalogue first and against
 * every chosen school's plan before anything is written. Output is for the Platform Admin (English).
 */
#[Signature('spmb:preset:apply {preset : Preset name (database/presets/<name>/preset.json) or path to a preset file} {--school=* : Slug(s) of the school(s)} {--all : Every school} {--overwrite : The file wins over values the school already has} {--dry-run : Show what would change without writing}')]
#[Description('Apply a preset (starting settings and modules) to schools')]
final class ApplyPresetCommand extends Command
{
    public function handle(PresetLoader $loader, PresetApplier $applier, PresetSections $sections): int
    {
        $name = $this->argument('preset');
        /** @var list<string> $slugs */
        $slugs = array_values(array_unique((array) $this->option('school')));
        $all = (bool) $this->option('all');
        $overwrite = (bool) $this->option('overwrite');
        $dryRun = (bool) $this->option('dry-run');

        if ($all === ($slugs !== [])) {
            $this->error('Name the school(s) with --school=<slug>, or use --all (not both).');

            return self::FAILURE;
        }

        try {
            $preset = $loader->load(is_string($name) ? $name : '');
        } catch (InvalidPreset $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $schools = $all
            ? School::query()->orderBy('slug')->get()->all()
            : School::query()->whereIn('slug', $slugs)->orderBy('slug')->get()->all();

        $missing = array_diff($slugs, array_map(static fn (School $school): string => $school->slug, $schools));

        if ($missing !== []) {
            $this->error('Unknown school slug(s): '.implode(', ', $missing).'.');

            return self::FAILURE;
        }

        $failed = false;

        foreach ($schools as $school) {
            try {
                $applier->check($preset, $school);
            } catch (InvalidPreset $exception) {
                $this->error($exception->getMessage());
                $failed = true;
            }
        }

        if ($failed) {
            $this->error('Nothing was applied.');

            return self::FAILURE;
        }

        $mode = $overwrite ? 'overwrite' : 'add missing only';
        $this->info("Preset [{$preset->name}] ({$preset->file}), mode: {$mode}".($dryRun ? ', dry run: nothing is written' : '').'.');

        $rows = [];

        foreach ($schools as $school) {
            $result = $applier->apply($preset, $school, $overwrite, $dryRun);
            $rows[] = [$result->school, count($result->added), count($result->kept), count($result->overwritten), $this->modules($result)];

            if ($this->output->isVerbose()) {
                $this->details($result);
            }
        }

        $this->table(['School', 'Added', 'Kept', 'Overwritten', 'Modules'], $rows);

        foreach ($sections->pending($preset) as $section => $count) {
            $this->warn("Not applied yet (later stages): {$section} ({$count}).");
        }

        return self::SUCCESS;
    }

    private function modules(PresetResult $result): string
    {
        if ($result->modules !== PresetResult::MODULES_SYNCED) {
            return $result->modules;
        }

        $parts = [];

        if ($result->modulesOn !== []) {
            $parts[] = 'on: '.implode(', ', $result->modulesOn);
        }

        if ($result->modulesOff !== []) {
            $parts[] = 'off: '.implode(', ', $result->modulesOff);
        }

        return 'synced ('.implode('; ', $parts).')';
    }

    private function details(PresetResult $result): void
    {
        $this->line("School [{$result->school}]");

        foreach (['added' => $result->added, 'kept' => $result->kept, 'overwritten' => $result->overwritten] as $label => $keys) {
            foreach ($keys as $key) {
                $this->line("  {$label}: {$key}");
            }
        }

        foreach ($result->copiedAssets as $file) {
            $this->line("  copied: {$file}");
        }

        foreach ($result->sections as $section => $lines) {
            foreach ($lines as $line) {
                $this->line("  {$section}: {$line}");
            }
        }

        if ($result->generatedWebhookSecret) {
            $this->line('  generated: '.PresetApplier::WEBHOOK_SECRET);
        }
    }
}
