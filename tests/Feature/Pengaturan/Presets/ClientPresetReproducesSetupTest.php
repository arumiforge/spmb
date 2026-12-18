<?php

declare(strict_types=1);

use App\Platform\Presets\PresetApplier;
use App\Platform\Presets\PresetLoader;
use App\Platform\Settings\Contracts\SchoolSettings;
use App\Tenancy\Tasks\PrefixStorageTask;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Presets\PresetCatalogue;

/**
 * Every preset built from a client folder (`source`) gives a new school exactly the setup of that folder: the
 * classes, statements, number format, document types and waves of `setup.json` (notes left out; per item only the
 * keys the folder gives), and the texts and images of `branding/branding.json`.
 */
dataset('client presets', static fn (): array => array_map(
    static fn (string $name, string $source): array => [$name, $source],
    array_keys(PresetCatalogue::clientPresets()),
    PresetCatalogue::clientPresets(),
));

it('reproduces the setup of the client folder', function (string $name, string $source): void {
    $school = school('a', makeCurrent: false);

    resolve(PresetApplier::class)->apply(resolve(PresetLoader::class)->load($name), $school);

    $setup = PresetCatalogue::withoutNotes(PresetCatalogue::json(base_path($source.'/setup.json')));
    $actual = PresetCatalogue::setupOf($school);

    expect($setup)->toBeArray()->not->toBeEmpty();

    foreach ((array) $setup as $key => $expected) {
        expect(PresetCatalogue::described($expected, $actual[$key] ?? null))->toBe($expected, "setup.json [{$key}] differs from the school");
    }
})->with('client presets');

it('gives the school the texts and images of the client branding', function (string $name, string $source): void {
    $school = school('a', makeCurrent: false);
    $preset = resolve(PresetLoader::class)->load($name);
    $file = base_path($source.'/branding/branding.json');

    if (! is_file($file)) {
        $this->markTestSkipped('The client folder has no branding.json.');
    }

    resolve(PresetApplier::class)->apply($preset, $school);
    $branding = PresetCatalogue::json($file);

    $school->execute(static function () use ($branding, $preset): void {
        $settings = resolve(SchoolSettings::class);

        foreach (array_keys((array) ($branding['settings'] ?? [])) as $key) {
            $setting = PresetCatalogue::BRANDING_SETTINGS[$key] ?? null;
            expect($setting)->not->toBeNull("branding.json settings.{$key} has no setting")
                ->and($settings->has((string) $setting))->toBeTrue("setting [{$setting}] was not stored");
        }

        foreach (array_keys((array) ($branding['images'] ?? [])) as $key) {
            $setting = (string) (PresetCatalogue::BRANDING_IMAGES[$key] ?? '');
            $path = $settings->get($setting);
            $asset = $preset->assets[$setting] ?? null;

            expect($path)->toBeString("image setting [{$setting}] was not stored")
                ->and(Storage::disk(PrefixStorageTask::DISK)->exists((string) $path))->toBeTrue("image [{$path}] is not on the school disk")
                ->and(is_string($asset) && Storage::disk(PrefixStorageTask::DISK)->get((string) $path) === file_get_contents($preset->assetPath($asset)))->toBeTrue("image [{$path}] differs from the preset");
        }
    });
})->with('client presets');
