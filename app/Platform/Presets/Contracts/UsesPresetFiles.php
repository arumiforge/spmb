<?php

declare(strict_types=1);

namespace App\Platform\Presets\Contracts;

/**
 * A preset section whose items name files of the preset folder (`assets/<file>`), for example the document templates
 * of `document_types` (D-225). PresetApplier checks the files with validateFiles() right after validate(), and copies
 * them with copyFiles() right before apply(), both with the folder that holds the preset file; apply() itself then
 * only stores the school-disk paths. Implementations hold no per-school state.
 */
interface UsesPresetFiles
{
    /**
     * Checks the files the section's data names against the preset folder, without touching any database. Called
     * only when validate() found no problem.
     *
     * @return list<string> problems in the format of PresetSection::validate(); empty when the files are fine
     */
    public function validateFiles(mixed $data, string $directory): array;

    /**
     * Copies the named files to the current school's disk (called inside the school's tenancy, before apply()). A file
     * already there with the same content is skipped; a different one is replaced only with `$overwrite`. In a dry run
     * nothing is written.
     *
     * @return list<string> school-disk paths written (or, in a dry run, to be written)
     */
    public function copyFiles(mixed $data, string $directory, bool $overwrite, bool $dryRun): array;
}
