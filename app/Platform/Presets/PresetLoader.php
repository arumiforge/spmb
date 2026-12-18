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
 * Reads and checks a preset file (D-186). A preset is named by `[a-z0-9-]+` (file
 * `database/presets/<name>/preset.json`) or given as a path. Format, version 1:
 *
 *     {"version": 1, "settings": {key: value}, "modules": [keys], "document_types": [], "lists": {}, "templates": {}}
 *
 * `version` and `settings` are required, the rest optional; any other top-level key fails. Settings must be school
 * settings of the catalogue (no platform, plan or secret keys) with a valid value. Modules must be known to the
 * module registry; whether a school's plan allows them is checked when the preset is applied (PresetApplier).
 * Holds no state: safe as a singleton.
 */
final readonly class PresetLoader
{
    public const string NAME_FORMAT = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    private const array KEYS = ['version', 'settings', 'modules', 'document_types', 'lists', 'templates'];

    public function __construct(
        private SettingsCatalogue $catalogue,
        private SettingCaster $caster,
        private ModuleRegistry $modules,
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

        foreach (['lists', 'templates'] as $section) {
            if (array_key_exists($section, $top) && ! $top[$section] instanceof stdClass) {
                throw InvalidPreset::key($file, $section, 'must be a JSON object.');
            }
        }

        if (array_key_exists('document_types', $top) && ! is_array($top['document_types'])) {
            throw InvalidPreset::key($file, 'document_types', 'must be a JSON array.');
        }

        return new Preset(
            name: $this->nameOf($preset, $path),
            file: $file,
            version: Preset::VERSION,
            settings: $this->settings($file, $top['settings']),
            modules: array_key_exists('modules', $top) ? $this->moduleKeys($file, $top['modules']) : null,
            documentTypes: array_values($this->toArray($top['document_types'] ?? [])),
            lists: $this->named($top['lists'] ?? new stdClass),
            templates: $this->named($top['templates'] ?? new stdClass),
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

    /**
     * @return array<array-key, mixed>
     */
    private function toArray(mixed $value): array
    {
        $plain = $this->toPlain($value);

        return is_array($plain) ? $plain : [];
    }

    /**
     * A JSON object section (already checked to be one) as name => plain value.
     *
     * @return array<string, mixed>
     */
    private function named(mixed $section): array
    {
        $named = [];

        if ($section instanceof stdClass) {
            foreach (get_object_vars($section) as $name => $value) {
                $named[(string) $name] = $this->toPlain($value);
            }
        }

        return $named;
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
