<?php

declare(strict_types=1);

use App\Platform\Presets\Exceptions\InvalidPreset;
use App\Platform\Presets\Preset;
use App\Platform\Presets\PresetLoader;
use Tests\Support\Modules\FakeModules;
use Tests\Support\Presets\PresetFiles;

function presetLoader(): PresetLoader
{
    return resolve(PresetLoader::class);
}

it('loads the shipped presets by name', function (string $name): void {
    $preset = presetLoader()->load($name);

    expect($preset->name)->toBe($name)
        ->and($preset->file)->toBe("database/presets/{$name}/preset.json")
        ->and($preset->version)->toBe(1)
        ->and($preset->settings)->not->toBeEmpty()
        ->and($preset->modules)->toBeNull()
        ->and($preset->notAppliedYet())->toBe([]);
})->with(['umum', 'demo']);

it('loads a preset by path and keeps the sections later stages apply', function (): void {
    $path = PresetFiles::write([
        'version' => 1,
        'settings' => ['school.identity.motto' => ['id' => 'Maju bersama']],
        'document_types' => [['code' => 'akta', 'label' => 'Akta kelahiran']],
        'lists' => ['pekerjaan' => ['Petani', 'Guru']],
        'templates' => new stdClass,
    ], 'contoh');

    $preset = presetLoader()->load($path);

    expect($preset->name)->toBe('contoh')
        ->and($preset->settings)->toBe(['school.identity.motto' => ['id' => 'Maju bersama']])
        ->and($preset->documentTypes)->toBe([['code' => 'akta', 'label' => 'Akta kelahiran']])
        ->and($preset->lists)->toBe(['pekerjaan' => ['Petani', 'Guru']])
        ->and($preset->templates)->toBe([])
        ->and($preset->notAppliedYet())->toBe(['document_types' => 1, 'lists' => 1]);
});

it('reads known modules, sorted and without duplicates', function (): void {
    FakeModules::register();

    expect(presetLoader()->load(PresetFiles::modules())->modules)->toBe(['contoh-satu', 'pengaturan']);
});

it('refuses an invalid preset with a message naming the file and the key', function (array|string $data, string $message): void {
    FakeModules::register();
    $path = PresetFiles::write($data);

    expect(fn (): Preset => presetLoader()->load($path))->toThrow(InvalidPreset::class, $message);
})->with([
    'unknown setting' => [['version' => 1, 'settings' => ['school.tidak_ada' => 1]], 'key [settings.school.tidak_ada]: unknown setting'],
    'platform setting' => [['version' => 1, 'settings' => ['platform.identity.name' => 'X']], 'key [settings.platform.identity.name]: is a platform setting'],
    'secret setting' => [['version' => 1, 'settings' => ['messages.fonnte_token' => 'abc']], 'key [settings.messages.fonnte_token]: is a secret'],
    'excluded key' => [['version' => 1, 'settings' => ['school.modules' => []]], 'use the top-level "modules" list'],
    'invalid value' => [['version' => 1, 'settings' => ['school.timezone' => 'Europe/Paris']], 'key [settings.school.timezone]: invalid value'],
    'unknown top-level key' => [['version' => 1, 'settings' => new stdClass, 'extra' => true], 'key [extra]: unknown top-level key'],
    'wrong version' => [['version' => 2, 'settings' => new stdClass], 'key [version]: must be 1'],
    'settings not an object' => [['version' => 1, 'settings' => ['a', 'b']], 'key [settings]: must be a JSON object'],
    'unknown module' => [['version' => 1, 'settings' => new stdClass, 'modules' => ['tidak-ada']], 'key [modules.0]: unknown module [tidak-ada]'],
    'modules not a list' => [['version' => 1, 'settings' => new stdClass, 'modules' => 'contoh-satu'], 'key [modules]: must be a JSON array'],
    'lists not an object' => [['version' => 1, 'settings' => new stdClass, 'lists' => ['a']], 'key [lists]: must be a JSON object'],
    'document types not a list' => [['version' => 1, 'settings' => new stdClass, 'document_types' => 'akta'], 'key [document_types]: must be a JSON array'],
    'bad JSON' => ['{"version": 1,', 'not valid JSON'],
    'not an object' => ['[1, 2]', 'the top level must be a JSON object'],
]);

it('refuses a preset that does not exist', function (string $preset): void {
    expect(fn (): Preset => presetLoader()->load($preset))->toThrow(InvalidPreset::class, "Preset [{$preset}] not found");
})->with(['tidak-ada', '/tidak/ada.json', '../umum']);
