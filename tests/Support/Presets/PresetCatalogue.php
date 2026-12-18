<?php

declare(strict_types=1);

namespace Tests\Support\Presets;

use App\Central\Models\School;
use App\Platform\Presets\PresetSections;
use App\Platform\Settings\Contracts\SchoolSettings;

/**
 * The presets of `database/presets` for tests that run over every one of them, and the way back from a school's
 * tables to the shape of a client's `setup.json` (`spmb:preset:from-client`, D-225), so a test can check that a
 * client preset reproduces the setup it was built from.
 */
final class PresetCatalogue
{
    /** Sections of the R8 tables; a preset must not leave any of them pending. */
    public const array R8_SECTIONS = ['academic_years', 'classes', 'statements', 'waves', 'document_types'];

    /** branding.json `settings` → setting key (an independent copy of the converter's map). */
    public const array BRANDING_SETTINGS = [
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

    /** branding.json `images` → image setting. */
    public const array BRANDING_IMAGES = [
        'logo' => 'school.branding.logo_square',
        'logoWide' => 'school.branding.logo_landscape',
        'logoWideDark' => 'school.branding.logo_dark',
        'partnerLogo' => 'school.identity.parent_organization_logo',
        'shareImage' => 'school.branding.share_image',
        'icon' => 'school.branding.app_icon',
        'favicon' => 'school.branding.favicon',
    ];

    /**
     * Names of every preset in the presets folder.
     *
     * @return list<string>
     */
    public static function names(): array
    {
        $names = array_map(static fn (string $file): string => basename(dirname($file)), glob(self::directory().'/*/preset.json') ?: []);
        sort($names);

        return $names;
    }

    /**
     * The presets folder; found without the application, so datasets can list the presets before it boots.
     */
    public static function directory(): string
    {
        return dirname(__DIR__, 3).'/database/presets';
    }

    /**
     * Presets built from a client folder (with `source`), as `name => source` (`clients/<dir>`).
     *
     * @return array<string, string>
     */
    public static function clientPresets(): array
    {
        $presets = [];

        foreach (self::names() as $name) {
            $source = self::json(self::directory()."/{$name}/preset.json")['source'] ?? null;

            if (is_string($source)) {
                $presets[$name] = $source;
            }
        }

        return $presets;
    }

    /**
     * A JSON file as an array.
     *
     * @return array<string, mixed>
     */
    public static function json(string $path): array
    {
        /** @var array<string, mixed> */
        return json_decode((string) file_get_contents($path), true, 64, JSON_THROW_ON_ERROR);
    }

    /**
     * `$value` without any `_catatan` key, at every depth.
     */
    public static function withoutNotes(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        unset($value['_catatan']);

        return array_map(self::withoutNotes(...), $value);
    }

    /**
     * The school's R8 tables and number settings in the shape of a client's `setup.json`: `classes` (with their
     * `statements`), `statements`, `registration` (`numberFormat`, `numberScope`), `documentTypes` and `waves`
     * keyed by academic year.
     *
     * @return array<string, mixed>
     */
    public static function setupOf(School $school): array
    {
        $sections = resolve(PresetSections::class)->export($school);
        [$format, $scope] = $school->execute(static fn (): array => [
            resolve(SchoolSettings::class)->get('registration.number.format'),
            resolve(SchoolSettings::class)->get('registration.number.scope'),
        ]);

        return [
            'classes' => $sections['classes'] ?? [],
            'statements' => $sections['statements'] ?? [],
            'registration' => ['numberFormat' => $format, 'numberScope' => $scope === 'academic_year' ? 'year' : $scope],
            'documentTypes' => $sections['document_types'] ?? [],
            'waves' => $sections['waves'] ?? [],
        ];
    }

    /**
     * The part of `$actual` that `$expected` describes: for every list item (matched by `code`, `number` or
     * position) and every object only the keys `$expected` has, so it can be compared with `$expected` as a whole.
     */
    public static function described(mixed $expected, mixed $actual): mixed
    {
        if (! is_array($expected) || ! is_array($actual)) {
            return $actual;
        }

        if (array_is_list($expected)) {
            $byKey = self::itemsByKey($actual);

            return array_map(static function (mixed $item, int $index) use ($actual, $byKey): mixed {
                $key = self::itemKey($item);
                $match = $key !== null ? ($byKey[$key] ?? null) : ($actual[$index] ?? null);

                return self::described($item, $match);
            }, $expected, array_keys($expected));
        }

        $described = [];

        foreach (array_keys($expected) as $key) {
            $described[$key] = array_key_exists($key, $actual) ? self::described($expected[$key], $actual[$key]) : '(missing)';
        }

        return $described;
    }

    /**
     * @param  array<array-key, mixed>  $items
     * @return array<string, mixed>
     */
    private static function itemsByKey(array $items): array
    {
        $byKey = [];

        foreach ($items as $item) {
            $key = self::itemKey($item);

            if ($key !== null) {
                $byKey[$key] = $item;
            }
        }

        return $byKey;
    }

    private static function itemKey(mixed $item): ?string
    {
        if (! is_array($item)) {
            return null;
        }

        $key = $item['code'] ?? $item['number'] ?? null;

        return is_scalar($key) ? (string) $key : null;
    }
}
