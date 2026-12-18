<?php

declare(strict_types=1);

namespace App\Platform\Presets;

use App\Platform\Presets\Exceptions\InvalidPreset;
use App\Platform\Settings\SettingsCatalogue;
use Illuminate\Support\Facades\File;
use JsonException;
use stdClass;

/**
 * Builds a client preset (D-225) from a client folder: `setup.json` (classes, statements, registration number,
 * document types, waves) and `branding/branding.json` (identity texts and images). Notes (`_catatan`) are left out
 * everywhere. Document types take their names, texts, extensions and sizes from the standard list of the `umum`
 * preset and the client's flags on top; settings start from the `umum` settings. The output is deterministic (fixed
 * key order, pretty JSON, trailing newline), so building again from the same folder gives the same file.
 *
 * Knows no client: everything comes from the folder. Holds no state: safe as a singleton.
 */
final readonly class ClientPresetConverter
{
    /** Preset holding the standard document list and the starting settings. */
    public const string STANDARD = 'umum';

    public const string NOTE = '_catatan';

    public const string DIR_FORMAT = '/^[A-Za-z0-9][A-Za-z0-9_.-]*$/';

    private const array SETUP_KEYS = ['classes', 'statements', 'registration', 'documentTypes', 'waves'];

    private const array CLASS_KEYS = ['code', 'name', 'name_en', 'name_ar', 'description', 'description_en', 'description_ar', 'is_active', 'sort_order', 'statements'];

    private const array STATEMENT_KEYS = ['code', 'text', 'text_en', 'text_ar', 'is_required', 'is_active', 'sort_order'];

    private const array WAVE_KEYS = [
        'number', 'name', 'name_en', 'name_ar', 'opens_at', 'closes_at', 'quota', 'quota_mode', 'online_quota',
        'announcement_at', 'reregistration_starts_at', 'reregistration_ends_at', 'test_schedule_pending',
        'description', 'description_en', 'description_ar', 'is_active',
    ];

    /** Keys a document type outside the standard list must give (the ones SaveDocumentType requires). */
    private const array NEW_DOCUMENT_KEYS = ['name', 'kind', 'due_self', 'due_assisted', 'max_size_kb', 'extensions'];

    private const array DOCUMENT_KEYS = [
        'code', 'name', 'name_en', 'name_ar', 'description', 'description_en', 'description_ar', 'kind', 'in_form',
        'due_self', 'due_assisted', 'show_on_card', 'is_required', 'may_follow', 'max_size_kb', 'extensions',
        'template', 'template_name', 'template_enabled', 'template_label', 'template_label_en', 'template_label_ar', 'sort_order',
        'is_active',
    ];

    /** `registration.numberScope` of setup.json → `registration.number.scope` (D-226). */
    private const array NUMBER_SCOPES = ['year' => 'academic_year', 'academic_year' => 'academic_year', 'all' => 'all'];

    /** branding.json `settings` → setting key; values marked translated become `{"id": value}`. */
    private const array BRANDING_SETTINGS = [
        'name' => 'school.identity.name',
        'shortName' => 'school.identity.short_name',
        'tagline' => 'school.identity.tagline',
        'motto' => 'school.identity.motto',
        'website' => 'school.identity.website',
        'mapEmbed' => 'school.identity.map_embed',
        'primaryColor' => 'school.branding.brand_color',
        'partnerName' => 'school.identity.parent_organization_name',
        'illustrationAccent' => 'school.branding.art_accent',
    ];

    private const array TRANSLATED = ['tagline', 'motto'];

    /** branding.json `images` → image setting (copied as an asset). */
    private const array BRANDING_IMAGES = [
        'logo' => 'school.branding.logo_square',
        'logoWide' => 'school.branding.logo_landscape',
        'logoWideDark' => 'school.branding.logo_dark',
        'partnerLogo' => 'school.identity.parent_organization_logo',
        'shareImage' => 'school.branding.share_image',
        'icon' => 'school.branding.app_icon',
        'favicon' => 'school.branding.favicon',
    ];

    public function __construct(
        private PresetLoader $loader,
        private SettingsCatalogue $catalogue,
    ) {}

    /**
     * The preset data and the images to copy (`assets/<file>` → absolute source path).
     *
     * @param  string  $clientPath  absolute path of `clients/<dir>`
     * @return array{preset: array<string, mixed>, files: array<string, string>}
     *
     * @throws InvalidPreset
     */
    public function build(string $clientPath, string $dir): array
    {
        $setupFile = $clientPath.'/setup.json';
        $setup = $this->read($setupFile);

        foreach (array_keys($setup) as $key) {
            if (! in_array($key, self::SETUP_KEYS, true)) {
                throw InvalidPreset::key($this->display($setupFile), (string) $key, 'unknown key; known: '.implode(', ', self::SETUP_KEYS).'.');
            }
        }

        $standard = $this->loader->load(self::STANDARD);
        $settings = $standard->settings;

        $registration = $this->map($setup['registration'] ?? []);

        if (isset($registration['numberFormat'])) {
            $settings['registration.number.format'] = $registration['numberFormat'];
        }

        if (isset($registration['numberScope'])) {
            $scope = is_string($registration['numberScope']) ? $registration['numberScope'] : '';
            $settings['registration.number.scope'] = self::NUMBER_SCOPES[$scope]
                ?? throw InvalidPreset::key($this->display($setupFile), 'registration.numberScope', 'must be year, academic_year or all.');
        }

        [$brandingSettings, $assets, $files] = $this->branding($clientPath);
        $settings = [...$settings, ...$brandingSettings];

        $waves = $this->waves($this->map($setup['waves'] ?? []));

        return [
            'preset' => [
                'version' => Preset::VERSION,
                'source' => 'clients/'.$dir,
                'settings' => $this->inCatalogueOrder($settings),
                'assets' => $assets === [] ? new stdClass : $assets,
                'academic_years' => $this->academicYears(array_keys($waves)),
                'classes' => array_map($this->classItem(...), $this->items($setup['classes'] ?? [])),
                'statements' => array_map(fn (mixed $item): array => $this->ordered($item, self::STATEMENT_KEYS), $this->items($setup['statements'] ?? [])),
                'waves' => $waves === [] ? new stdClass : $waves,
                'document_types' => $this->documentTypes($this->items($setup['documentTypes'] ?? []), $standard, $setupFile),
                'form' => 'standard',
                'flows' => 'standard',
            ],
            'files' => $files,
        ];
    }

    /**
     * Writes `<presets>/<name>/preset.json` and the images into `<presets>/<name>/assets/`.
     *
     * @return list<string> files written, absolute paths
     *
     * @throws InvalidPreset
     */
    public function write(string $clientPath, string $dir, string $presetPath): array
    {
        $built = $this->build($clientPath, $dir);
        $file = $presetPath.'/preset.json';

        if (is_file($file)) {
            $existing = $this->read($file);

            if (($existing['source'] ?? null) !== $built['preset']['source']) {
                throw InvalidPreset::in($this->display($file), 'exists and was not built from clients/'.$dir.'; choose another name.');
            }
        }

        File::ensureDirectoryExists($presetPath);
        File::put($file, self::encode($built['preset']));
        $written = [$file];

        foreach ($built['files'] as $asset => $source) {
            $target = $presetPath.'/'.$asset;
            File::ensureDirectoryExists(dirname($target));

            if (! is_file($target) || md5_file($target) !== md5_file($source)) {
                File::copy($source, $target);
            }

            $written[] = $target;
        }

        return $written;
    }

    /**
     * @param  array<string, mixed>  $preset
     */
    public static function encode(array $preset): string
    {
        return json_encode($preset, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n";
    }

    /**
     * @return array{array<string, mixed>, array<string, string>, array<string, string>}
     *
     * @throws InvalidPreset
     */
    private function branding(string $clientPath): array
    {
        $file = $clientPath.'/branding/branding.json';

        if (! is_file($file)) {
            return [[], [], []];
        }

        $branding = $this->read($file);
        $settings = $assets = $files = [];

        foreach ($this->map($branding['settings'] ?? []) as $key => $value) {
            $setting = self::BRANDING_SETTINGS[$key]
                ?? throw InvalidPreset::key($this->display($file), 'settings.'.$key, 'unknown; known: '.implode(', ', array_keys(self::BRANDING_SETTINGS)).'.');

            $settings[$setting] = in_array($key, self::TRANSLATED, true) ? ['id' => $value] : $value;
        }

        foreach ($this->map($branding['images'] ?? []) as $key => $image) {
            $setting = self::BRANDING_IMAGES[$key]
                ?? throw InvalidPreset::key($this->display($file), 'images.'.$key, 'unknown; known: '.implode(', ', array_keys(self::BRANDING_IMAGES)).'.');

            $asset = PresetAssets::FOLDER.'/'.(is_string($image) ? $image : '');
            $source = $clientPath.'/branding/'.(is_string($image) ? $image : '');

            if (preg_match(PresetAssets::PATH_FORMAT, $asset) !== 1 || ! is_file($source)) {
                throw InvalidPreset::key($this->display($file), 'images.'.$key, 'must name an image file (png, jpg, jpeg, webp, gif or ico) in the branding folder.');
            }

            $assets[$setting] = $asset;
            $files[$asset] = $source;
        }

        $order = array_flip(PresetAssets::SETTINGS);
        uksort($assets, static fn (string $a, string $b): int => $order[$a] <=> $order[$b]);
        ksort($files);

        return [$settings, $assets, $files];
    }

    /**
     * @param  array<string, mixed>  $waves
     * @return array<string, list<array<string, mixed>>>
     */
    private function waves(array $waves): array
    {
        ksort($waves, SORT_STRING);

        return array_map(
            fn (mixed $list): array => array_map(fn (mixed $wave): array => $this->ordered($wave, self::WAVE_KEYS), $this->items($list)),
            $waves,
        );
    }

    /**
     * One active academic year per wave year; the latest is the current one.
     *
     * @param  list<string>  $codes  sorted
     * @return list<array<string, mixed>>
     */
    private function academicYears(array $codes): array
    {
        $last = array_key_last($codes);

        return array_map(static fn (string $code, int $index): array => [
            'code' => $code,
            'name' => 'Tahun Ajaran '.$code,
            'status' => 'active',
            'is_current' => $index === $last,
        ], $codes, array_keys($codes));
    }

    /**
     * @return array<string, mixed>
     */
    private function classItem(mixed $class): array
    {
        $item = $this->ordered($class, self::CLASS_KEYS);

        if (array_key_exists('statements', $item)) {
            $item['statements'] = array_map(fn (mixed $statement): array => $this->ordered($statement, self::STATEMENT_KEYS), $this->items($item['statements']));
        }

        return $item;
    }

    /**
     * @param  list<mixed>  $types
     * @return list<array<string, mixed>>
     *
     * @throws InvalidPreset
     */
    private function documentTypes(array $types, Preset $standard, string $setupFile): array
    {
        $known = [];

        foreach ($this->items($standard->section('document_types') ?? []) as $type) {
            $type = $this->map($type);
            $known[is_string($type['code'] ?? null) ? $type['code'] : ''] = $type;
        }

        $result = [];

        foreach ($types as $index => $type) {
            $type = $this->map($type);
            $code = is_string($type['code'] ?? null) ? $type['code'] : '';
            $base = $known[$code] ?? null;

            $missing = $base === null ? array_values(array_diff(self::NEW_DOCUMENT_KEYS, array_keys($type))) : [];

            if ($missing !== []) {
                throw InvalidPreset::key($this->display($setupFile), "documentTypes.{$index}", "document type [{$code}] is not in the standard list of the ".self::STANDARD.' preset; give it '.implode(', ', $missing).'.');
            }

            $result[] = $this->ordered(['is_active' => true, ...($base ?? []), ...$type, 'sort_order' => $type['sort_order'] ?? $index + 1], self::DOCUMENT_KEYS);
        }

        return $result;
    }

    /**
     * Known keys in the given order, then any other keys sorted; notes left out.
     *
     * @param  list<string>  $order
     * @return array<string, mixed>
     */
    private function ordered(mixed $item, array $order): array
    {
        $item = $this->map($item);
        $sorted = [];

        foreach ($order as $key) {
            if (array_key_exists($key, $item)) {
                $sorted[$key] = $item[$key];
                unset($item[$key]);
            }
        }

        ksort($item, SORT_STRING);

        return [...$sorted, ...$item];
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    private function inCatalogueOrder(array $settings): array
    {
        $order = array_flip(array_keys($this->catalogue->all()));
        uksort($settings, static fn (string $a, string $b): int => ($order[$a] ?? PHP_INT_MAX) <=> ($order[$b] ?? PHP_INT_MAX) ?: strcmp($a, $b));

        return $settings;
    }

    /**
     * @return array<string, mixed>
     *
     * @throws InvalidPreset
     */
    private function read(string $file): array
    {
        if (! is_file($file)) {
            throw InvalidPreset::in($this->display($file), 'file not found.');
        }

        try {
            $data = json_decode((string) file_get_contents($file), true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw InvalidPreset::in($this->display($file), 'not valid JSON ('.$exception->getMessage().').');
        }

        if (! is_array($data) || array_is_list($data)) {
            throw InvalidPreset::in($this->display($file), 'the top level must be a JSON object.');
        }

        return $this->map($this->withoutNotes($data));
    }

    private function withoutNotes(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        unset($value[self::NOTE]);

        return array_map($this->withoutNotes(...), $value);
    }

    /**
     * @return array<string, mixed>
     */
    private function map(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $map = [];

        foreach ($value as $key => $item) {
            $map[(string) $key] = $item;
        }

        return $map;
    }

    /**
     * @return list<mixed>
     */
    private function items(mixed $value): array
    {
        return is_array($value) ? array_values($value) : [];
    }

    private function display(string $path): string
    {
        $base = base_path().DIRECTORY_SEPARATOR;

        return str_starts_with($path, $base) ? substr($path, strlen($base)) : $path;
    }
}
