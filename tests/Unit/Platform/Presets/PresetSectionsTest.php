<?php

declare(strict_types=1);

use App\Platform\Presets\Preset;
use App\Platform\Presets\PresetSections;
use Tests\Support\Presets\FakeSection;

it('is one shared registry', function (): void {
    expect(resolve(PresetSections::class))->toBe(resolve(PresetSections::class));
});

it('lists registered sections in application order, whatever the order of registration', function (): void {
    $registry = new PresetSections;
    $registry->register(new FakeSection('templates'));
    $registry->register(new FakeSection('waves'));
    $registry->register(new FakeSection('academic_years'));
    $registry->register(new FakeSection('classes'));

    expect($registry->keys())->toBe(['academic_years', 'classes', 'waves', 'templates'])
        ->and($registry->has('waves'))->toBeTrue()
        ->and($registry->has('form'))->toBeFalse()
        ->and($registry->get('form'))->toBeNull()
        ->and($registry->get('classes')?->key())->toBe('classes');
});

it('lets a later registration replace an earlier one', function (): void {
    $registry = new PresetSections;
    $first = new FakeSection('classes');
    $second = new FakeSection('classes');
    $registry->register($first);
    $registry->register($second);

    expect($registry->all())->toBe(['classes' => $second]);
});

it('refuses a section that is not part of the preset format', function (string $key): void {
    expect(fn () => (new PresetSections)->register(new FakeSection($key)))
        ->toThrow(InvalidArgumentException::class, "Preset section [{$key}] is not part of the preset format");
})->with(['settings', 'assets', 'modules', 'tidak_ada']);

it('reports the sections with content that no applier handles yet', function (): void {
    $registry = new PresetSections;
    $registry->register(new FakeSection('classes'));
    $preset = new Preset('uji', 'uji.json', 1, [], sections: [
        'classes' => [['code' => '1']],
        'statements' => [],
        'waves' => ['2027/2028' => [['number' => 1], ['number' => 2]]],
        'form' => 'standard',
    ]);

    expect($registry->pending($preset))->toBe(['waves' => 2, 'form' => 1]);
});
