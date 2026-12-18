<?php

declare(strict_types=1);

use App\Platform\Permissions\PermissionRegistry;

it('uses the modul.aksi format for every key', function (): void {
    foreach ((new PermissionRegistry)->keys() as $key) {
        expect($key)->toMatch(PermissionRegistry::FORMAT);
    }
});

it('has unique keys and an Indonesian label for each', function (): void {
    $registry = new PermissionRegistry;

    expect($registry->keys())->toHaveCount(count(array_unique($registry->keys())));

    foreach ($registry->all() as $label) {
        expect($label)->toBeString()->not->toBeEmpty()
            ->and(mb_substr($label, 0, 1))->toBe(mb_strtoupper(mb_substr($label, 0, 1)))
            ->and($label)->not->toMatch('/\b(view|create|edit|delete|manage|settings)\b/i');
    }
});

it('keeps platform-level work out of school permissions', function (): void {
    $registry = new PermissionRegistry;

    expect($registry->has('sistem.server'))->toBeFalse()
        ->and($registry->has('sistem.cadangan'))->toBeFalse();
});

it('grants interview permissions per user only', function (): void {
    $registry = new PermissionRegistry;

    expect($registry->isUserOnly('wawancara.view'))->toBeTrue()
        ->and($registry->isUserOnly('pendaftar.view'))->toBeFalse();
});

it('groups keys by module', function (): void {
    $groups = (new PermissionRegistry)->grouped();

    expect($groups['daftar-ulang'])->toHaveKey('daftar-ulang.proses')
        ->and(array_keys($groups))->toContain('pendaftar', 'sistem');
});

it('refuses unknown or relabelled permissions declared by a module', function (): void {
    $registry = new PermissionRegistry;

    $registry->assertKnown(['pendaftar.view' => 'Melihat data pendaftar'], 'pendaftaran');

    expect(fn () => $registry->assertKnown(['pendaftar.terbang' => 'Terbang'], 'pendaftaran'))
        ->toThrow(InvalidArgumentException::class, 'unknown permission')
        ->and(fn () => $registry->assertKnown(['pendaftar.view' => 'Lihat'], 'pendaftaran'))
        ->toThrow(InvalidArgumentException::class, 'differently');
});
