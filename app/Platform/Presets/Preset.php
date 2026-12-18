<?php

declare(strict_types=1);

namespace App\Platform\Presets;

/**
 * A preset (D-186): starting settings and modules for a school, read from `database/presets/<name>/preset.json`.
 * Settings are already validated against the settings catalogue and given in their input form; modules are known
 * module keys. Document types, lists and message templates are kept as read and applied by later stages.
 */
final readonly class Preset
{
    public const int VERSION = 1;

    /** Sections that the format accepts but no stage applies yet (their tables arrive in R6–R9). */
    public const array PENDING_SECTIONS = ['document_types', 'lists', 'templates'];

    /**
     * @param  array<string, mixed>  $settings  school setting key → value, in catalogue order of the file
     * @param  list<string>|null  $modules  switchable module keys to turn on; null leaves the school's modules alone
     * @param  list<mixed>  $documentTypes
     * @param  array<string, mixed>  $lists
     * @param  array<string, mixed>  $templates
     */
    public function __construct(
        public string $name,
        public string $file,
        public int $version,
        public array $settings,
        public ?array $modules = null,
        public array $documentTypes = [],
        public array $lists = [],
        public array $templates = [],
    ) {}

    /**
     * Sections with content that this version does not apply yet, with their number of entries.
     *
     * @return array<string, int>
     */
    public function notAppliedYet(): array
    {
        return array_filter([
            'document_types' => count($this->documentTypes),
            'lists' => count($this->lists),
            'templates' => count($this->templates),
        ]);
    }
}
