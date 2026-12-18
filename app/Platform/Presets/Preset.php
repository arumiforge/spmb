<?php

declare(strict_types=1);

namespace App\Platform\Presets;

/**
 * A preset (D-186, D-225): starting settings, look, lists and modules for a school, read from
 * `database/presets/<name>/preset.json`. Settings are already validated against the settings catalogue and given in
 * their input form; assets are checked image files of the preset folder; modules are known module keys. The
 * table-backed sections are kept as read (plain PHP values) and applied by the section appliers that modules register
 * (PresetSections); a section without an applier is reported as pending.
 */
final readonly class Preset
{
    public const int VERSION = 1;

    /**
     * Table-backed sections in application order (after settings and assets, before modules). `lists` and
     * `templates` stay pending until the modules that own them.
     */
    public const array SECTIONS = [
        'academic_years',
        'classes',
        'statements',
        'waves',
        'document_types',
        'form',
        'flows',
        'lists',
        'templates',
    ];

    /**
     * @param  array<string, mixed>  $settings  school setting key → value, in the order of the file
     * @param  list<string>|null  $modules  switchable module keys to turn on; null leaves the school's modules alone
     * @param  array<string, string>  $assets  setting key → file path relative to the preset folder (`assets/<file>`)
     * @param  array<string, mixed>  $sections  section key (Preset::SECTIONS) → plain data, only sections in the file
     * @param  string|null  $source  folder a client preset was built from (`clients/<dir>`)
     * @param  string  $directory  absolute path of the folder holding the preset file
     */
    public function __construct(
        public string $name,
        public string $file,
        public int $version,
        public array $settings,
        public ?array $modules = null,
        public array $assets = [],
        public array $sections = [],
        public ?string $source = null,
        public string $directory = '',
    ) {}

    /**
     * The data of a section, or null when the file does not have it.
     */
    public function section(string $key): mixed
    {
        return $this->sections[$key] ?? null;
    }

    /**
     * Whether the file has the section with content (an empty list or object counts as absent).
     */
    public function hasSection(string $key): bool
    {
        return isset($this->sectionCounts()[$key]);
    }

    /**
     * Sections with content, in application order, with their number of entries (a string such as `"standard"`
     * counts as one entry; `waves` counts the waves of all years).
     *
     * @return array<string, int>
     */
    public function sectionCounts(): array
    {
        $counts = [];

        foreach (self::SECTIONS as $key) {
            $data = $this->section($key);
            $count = $key === 'waves' && is_array($data)
                ? array_sum(array_map($this->count(...), $data))
                : $this->count($data);

            if ($count > 0) {
                $counts[$key] = $count;
            }
        }

        return $counts;
    }

    /**
     * Absolute path of an asset file named in `assets` (`assets/<file>`).
     */
    public function assetPath(string $relative): string
    {
        return $this->directory.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative);
    }

    private function count(mixed $value): int
    {
        return match (true) {
            is_array($value) => count($value),
            $value === null, $value === '' => 0,
            default => 1,
        };
    }
}
