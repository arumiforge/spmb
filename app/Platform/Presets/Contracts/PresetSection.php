<?php

declare(strict_types=1);

namespace App\Platform\Presets\Contracts;

use App\Central\Models\School;
use App\Platform\Audit\Contracts\AuditActor;

/**
 * One table-backed section of a preset (D-225): `academic_years`, `classes`, `statements`, `waves`, `document_types`,
 * `form`, `flows`, `lists` or `templates`. The module that owns the tables registers it with
 * App\Platform\Presets\PresetSections in its provider's boot. PresetApplier calls it in the format's application order
 * (Preset::SECTIONS) after settings and assets and before modules.
 *
 * Implementations hold no per-school state (the registry is a process singleton under Octane).
 */
interface PresetSection
{
    /**
     * The top-level preset key this section reads, one of Preset::SECTIONS.
     */
    public function key(): string;

    /**
     * Checks the section's data (plain PHP: JSON objects as arrays) without touching any database. Called by
     * PresetApplier::check() before anything is written.
     *
     * @return list<string> problems, in English for the Platform Admin, each naming the item (for example
     *                      `classes.1.code: must be a whole number from 1 to 9.`); empty when the data is fine
     */
    public function validate(mixed $data): array;

    /**
     * Writes the section to the school. Called inside the school's tenancy (`School::execute`), inside the tenant
     * transaction (except in a dry run) and with the audit actor already set; do not switch tenancy here. Items are
     * matched by code (waves by year code and number): a missing item is added; an existing one is kept unless
     * `$overwrite`, then its values are replaced. Applying the same data twice changes nothing. Nothing is deleted.
     * In a dry run nothing is written and the lines say what would change.
     *
     * @return list<string> one line per change (or would-be change), e.g. `added class 2 (Kelas Tahfidz)`; empty when
     *                      nothing changed
     */
    public function apply(mixed $data, School $school, bool $overwrite, bool $dryRun, ?AuditActor $actor = null): array;

    /**
     * The school's current rows in the preset shape of this section, so that applying the export to a fresh school
     * gives the same rows (used by the reproduction test, D-225). Called inside the school's tenancy.
     */
    public function export(School $school): mixed;
}
