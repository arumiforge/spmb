<?php

declare(strict_types=1);

namespace App\Platform\Presets;

use App\Platform\Modules\ModuleRegistry;
use App\Platform\Presets\Exceptions\InvalidPreset;
use App\Platform\Settings\Contracts\SettingScope;
use App\Platform\Settings\SettingCaster;
use App\Platform\Settings\SettingsCatalogue;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use JsonException;
use stdClass;

/**
 * Reads and checks a preset file (D-186, D-225). A preset is named by `[a-z0-9-]+` (file
 * `database/presets/<name>/preset.json`) or given as a path. Format, version 1:
 *
 *     {"version": 1, "source": "clients/<dir>", "settings": {key: value}, "assets": {key: "assets/<file>"},
 *      "modules": [keys], "academic_years": [], "classes": [], "statements": [], "waves": {"<year>": []},
 *      "document_types": [], "form": "standard" | {}, "flows": "standard" | [], "lists": {}, "templates": {}}
 *
 * `version` and `settings` are required, the rest optional; any other top-level key fails. Settings must be school
 * settings of the catalogue (no platform, plan or secret keys) with a valid value. Assets must name image settings
 * and image files of the preset folder (PresetAssets). Modules must be known to the module registry; whether a
 * school's plan allows them is checked when the preset is applied (PresetApplier). Table-backed sections are checked
 * here for their top-level type only; their content is checked by the registered section appliers
 * (PresetApplier::check). Holds no state: safe as a singleton.
 */
final readonly class PresetLoader
{
    public const string NAME_FORMAT = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    private const array KEYS = ['version', 'source', 'settings', 'assets', 'modules', ...Preset::SECTIONS];

    /** Sections that must be a JSON array (list). */
    private const array LIST_SECTIONS = ['academic_years', 'classes', 'statements', 'document_types'];

    /** Sections that must be a JSON object. */
    private const array OBJECT_SECTIONS = ['waves', 'lists', 'templates'];

    /** `source` of a client preset: the folder under `clients/` it was built from. */
    public const string SOURCE_FORMAT = '/^clients\/[A-Za-z0-9][A-Za-z0-9_.-]*$/';

    public function __construct(
        private SettingsCatalogue $catalogue,
        private SettingCaster $caster,
        private ModuleRegistry $modules,
        private PresetAssets $assets,
    ) {}

    public static function directory(): string
    {
        return database_path('presets');
    }

    /**
     * @throws InvalidPreset
     */
    public function load(string $preset): Preset
    {
        $path = $this->resolve($preset);
        $file = $this->display($path);
        $contents = file_get_contents($path);

        if ($contents === false) {
            throw InvalidPreset::in($file, 'the file cannot be read.');
        }

        try {
            $data = json_decode($contents, false, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw InvalidPreset::in($file, 'not valid JSON ('.$exception->getMessage().').');
        }

        if (! $data instanceof stdClass) {
            throw InvalidPreset::in($file, 'the top level must be a JSON object.');
        }

        $top = get_object_vars($data);

        foreach (array_keys($top) as $key) {
            if (! in_array($key, self::KEYS, true)) {
                throw InvalidPreset::key($file, (string) $key, 'unknown top-level key; allowed: '.implode(', ', self::KEYS).'.');
            }
        }

        if (($top['version'] ?? null) !== Preset::VERSION) {
            throw InvalidPreset::key($file, 'version', 'must be '.Preset::VERSION.'.');
        }

        if (! ($top['settings'] ?? null) instanceof stdClass) {
            throw InvalidPreset::key($file, 'settings', 'must be a JSON object of setting key to value.');
        }

        if (array_key_exists('source', $top) && (! is_string($top['source']) || preg_match(self::SOURCE_FORMAT, $top['source']) !== 1)) {
            throw InvalidPreset::key($file, 'source', 'must be "clients/<folder>".');
        }

        $settings = $this->settings($file, $top['settings']);

        return new Preset(
            name: $this->nameOf($preset, $path),
            file: $file,
            version: Preset::VERSION,
            settings: $settings,
            modules: array_key_exists('modules', $top) ? $this->moduleKeys($file, $top['modules']) : null,
            assets: $this->assetPaths($file, $top['assets'] ?? new stdClass, dirname($path), $settings),
            sections: $this->sections($file, $data),
            source: isset($top['source']) && is_string($top['source']) ? $top['source'] : null,
            directory: dirname($path),
        );
    }

    /**
     * Path of the preset file for a name or a path.
     *
     * @throws InvalidPreset
     */
    public function resolve(string $preset): string
    {
        if (preg_match(self::NAME_FORMAT, $preset) === 1) {
            $path = self::directory().DIRECTORY_SEPARATOR.$preset.DIRECTORY_SEPARATOR.'preset.json';

            if (! is_file($path)) {
                throw InvalidPreset::notFound($preset, $this->display($path));
            }

            return $path;
        }

        $path = realpath($preset);

        if ($path === false || ! is_file($path)) {
            throw InvalidPreset::notFound($preset, $preset);
        }

        return $path;
    }

    /**
     * @return array<string, mixed>
     *
     * @throws InvalidPreset
     */
    private function settings(string $file, stdClass $settings): array
    {
        $values = [];

        foreach (get_object_vars($settings) as $key => $value) {
            $key = (string) $key;
            $values[$key] = $this->setting($file, $key, $this->toPlain($value));
        }

        return $values;
    }

    /**
     * @throws InvalidPreset
     */
    private function setting(string $file, string $key, mixed $value): mixed
    {
        $setting = 'settings.'.$key;

        if (array_key_exists($key, SettingsCatalogue::EXCLUDED)) {
            $hint = $key === 'school.modules' ? 'use the top-level "modules" list' : SettingsCatalogue::EXCLUDED[$key];

            throw InvalidPreset::key($file, $setting, "is not a setting ({$hint}).");
        }

        if (! $this->catalogue->has($key)) {
            throw InvalidPreset::key($file, $setting, 'unknown setting: not in the settings catalogue (rewrite plan §5).');
        }

        $definition = $this->catalogue->get($key);

        if ($definition->scope !== SettingScope::School || $this->catalogue->isEnvOnly($key)) {
            throw InvalidPreset::key($file, $setting, "is a {$definition->scope->value} setting; a preset only sets school settings.");
        }

        if ($definition->isSecret()) {
            throw InvalidPreset::key($file, $setting, 'is a secret; secrets never come from a preset file.');
        }

        try {
            $this->caster->validate($definition, $value);
        } catch (ValidationException $exception) {
            throw InvalidPreset::key($file, $setting, 'invalid value: '.implode(' ', $exception->validator->errors()->all()));
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, string>
     *
     * @throws InvalidPreset
     */
    private function assetPaths(string $file, mixed $assets, string $directory, array $settings): array
    {
        if (! $assets instanceof stdClass) {
            throw InvalidPreset::key($file, 'assets', 'must be a JSON object of setting key to "assets/<file>".');
        }

        $paths = [];

        foreach (get_object_vars($assets) as $key => $path) {
            $key = (string) $key;

            if (array_key_exists($key, $settings)) {
                throw InvalidPreset::key($file, 'assets.'.$key, 'is also in "settings"; name it in one place only.');
            }

            $problem = $this->assets->problem($key, $path, $directory);

            if ($problem !== null || ! is_string($path)) {
                throw InvalidPreset::key($file, 'assets.'.$key, $problem ?? 'must be a string.');
            }

            $paths[$key] = $path;
        }

        return $paths;
    }

    /**
     * The table-backed sections of the file as plain PHP values, after checking their top-level type.
     *
     * @return array<string, mixed>
     *
     * @throws InvalidPreset
     */
    private function sections(string $file, stdClass $data): array
    {
        $sections = [];

        foreach (Preset::SECTIONS as $key) {
            if (! property_exists($data, $key)) {
                continue;
            }

            $value = $data->{$key};

            $problem = match (true) {
                in_array($key, self::LIST_SECTIONS, true) => is_array($value) ? null : 'must be a JSON array.',
                in_array($key, self::OBJECT_SECTIONS, true) => $value instanceof stdClass ? null : 'must be a JSON object.',
                $key === 'form' => is_string($value) || $value instanceof stdClass ? null : 'must be "standard" or a form definition object.',
                default => is_string($value) || is_array($value) ? null : 'must be "standard" or a JSON array of flows.',
            };

            if ($problem !== null) {
                throw InvalidPreset::key($file, $key, $problem);
            }

            if ($key === 'waves' && $value instanceof stdClass) {
                foreach (get_object_vars($value) as $year => $waves) {
                    if (! is_array($waves)) {
                        throw InvalidPreset::key($file, "waves.{$year}", 'must be a JSON array of waves.');
                    }
                }
            }

            $sections[$key] = $this->toPlain($value);
        }

        return $sections;
    }

    /**
     * @return list<string>
     *
     * @throws InvalidPreset
     */
    private function moduleKeys(string $file, mixed $modules): array
    {
        if (! is_array($modules)) {
            throw InvalidPreset::key($file, 'modules', 'must be a JSON array of module keys.');
        }

        $keys = [];

        foreach ($modules as $index => $module) {
            if (! is_string($module) || ! $this->modules->has($module)) {
                $shown = is_string($module) ? $module : json_encode($module);

                throw InvalidPreset::key($file, "modules.{$index}", "unknown module [{$shown}]; known: ".implode(', ', $this->modules->keys()).'.');
            }

            $keys[] = $module;
        }

        $keys = array_values(array_unique($keys));
        sort($keys);

        return $keys;
    }

    /**
     * Decoded JSON (objects as stdClass) to plain PHP arrays.
     */
    private function toPlain(mixed $value): mixed
    {
        if ($value instanceof stdClass || is_array($value)) {
            return json_decode(json_encode($value, JSON_THROW_ON_ERROR), true, 64, JSON_THROW_ON_ERROR);
        }

        return $value;
    }

    private function nameOf(string $preset, string $path): string
    {
        if (preg_match(self::NAME_FORMAT, $preset) === 1) {
            return $preset;
        }

        return basename($path) === 'preset.json'
            ? basename(dirname($path))
            : Str::beforeLast(basename($path), '.');
    }

    /**
     * The path as shown in messages: relative to the project when inside it.
     */
    private function display(string $path): string
    {
        $base = base_path().DIRECTORY_SEPARATOR;

        return str_starts_with($path, $base) ? substr($path, strlen($base)) : $path;
    }
}
