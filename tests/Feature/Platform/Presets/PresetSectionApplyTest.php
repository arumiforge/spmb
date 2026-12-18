<?php

declare(strict_types=1);

use App\Platform\Presets\Exceptions\InvalidPreset;
use App\Platform\Presets\PresetApplier;
use App\Platform\Presets\PresetLoader;
use App\Platform\Presets\PresetSections;
use App\Platform\Settings\Contracts\SchoolSettings;
use Tests\Support\Presets\FakeSection;
use Tests\Support\Presets\PresetFiles;

beforeEach(function (): void {
    FakeSection::$calls = [];
    $sections = resolve(PresetSections::class);
    $sections->register(new FakeSection('waves'));
    $sections->register(new FakeSection('classes'));
});

it('applies registered sections in order inside the school and reports the rest as pending', function (): void {
    $school = school('a', makeCurrent: false);
    $path = PresetFiles::write([
        'version' => 1,
        'settings' => ['school.identity.short_name' => 'Sekolah Uji'],
        'classes' => ['reguler', 'tahfidz'],
        'waves' => ['2027/2028' => ['gelombang-1']],
        'templates' => ['kartu' => 'isi'],
    ]);

    $result = resolve(PresetApplier::class)->apply(resolve(PresetLoader::class)->load($path), $school);

    expect(FakeSection::$calls)->toBe(['classes (current, write, console)', 'waves (current, write, console)'])
        ->and($result->sections)->toBe([
            'classes' => ['classes: added reguler', 'classes: added tahfidz'],
            'waves' => ['waves: added ?'],
        ])
        ->and($result->notAppliedYet)->toBe(['templates' => 1])
        ->and($result->changed())->toBeTrue()
        ->and($school->execute(static fn (): mixed => resolve(SchoolSettings::class)->get('school.identity.short_name')))->toBe('Sekolah Uji');
});

it('passes the dry run on to the sections', function (): void {
    $school = school('a', makeCurrent: false);
    $path = PresetFiles::write(['version' => 1, 'settings' => new stdClass, 'classes' => ['reguler']]);

    resolve(PresetApplier::class)->apply(resolve(PresetLoader::class)->load($path), $school, dryRun: true);

    expect(FakeSection::$calls)->toBe(['classes (current, dry run, console)']);
});

it('skips registered sections the preset leaves empty', function (): void {
    $school = school('a', makeCurrent: false);
    $path = PresetFiles::write(['version' => 1, 'settings' => new stdClass, 'classes' => [], 'waves' => new stdClass]);

    $result = resolve(PresetApplier::class)->apply(resolve(PresetLoader::class)->load($path), $school);

    expect(FakeSection::$calls)->toBe([])
        ->and($result->sections)->toBe([]);
});

it('checks registered sections before writing anything', function (): void {
    $school = school('a', makeCurrent: false);
    $path = PresetFiles::write([
        'version' => 1,
        'settings' => ['school.identity.short_name' => 'Sekolah Uji'],
        'classes' => ['reguler', 7],
    ]);
    $preset = resolve(PresetLoader::class)->load($path);

    expect(fn () => resolve(PresetApplier::class)->apply($preset, $school))
        ->toThrow(InvalidPreset::class, 'key [classes]: classes.1: must be a string.');

    expect(FakeSection::$calls)->toBe([])
        ->and($school->execute(static fn (): bool => resolve(SchoolSettings::class)->has('school.identity.short_name')))->toBeFalse();
});

it('exports every registered section inside the school', function (): void {
    $school = school('a', makeCurrent: false);

    expect(resolve(PresetSections::class)->export($school))->toMatchArray([
        'classes' => ['classes', true],
        'waves' => ['waves', true],
    ]);
});

it('passes the check for every preset in the presets folder', function (): void {
    $school = school('a', makeCurrent: false);
    $names = array_map(basename(...), glob(PresetLoader::directory().'/*', GLOB_ONLYDIR) ?: []);

    foreach ($names as $name) {
        resolve(PresetApplier::class)->check(resolve(PresetLoader::class)->load($name), $school);
    }

    expect($names)->toContain('umum', 'demo');
});
