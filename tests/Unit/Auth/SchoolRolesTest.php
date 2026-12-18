<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Auth\Roles\SchoolRoles;
use App\Platform\Permissions\PermissionRegistry;

it('lists every role of D-130 with permissions from the registry only', function (): void {
    $registry = resolve(PermissionRegistry::class);
    $roles = resolve(SchoolRoles::class)->all();

    expect(array_keys($roles))->toBe(array_map(static fn (SchoolRole $role): string => $role->value, SchoolRole::cases()));

    foreach ($roles as $permissions) {
        expect($permissions)->not->toBeEmpty();

        foreach ($permissions as $key) {
            expect($registry->has($key))->toBeTrue("Unknown permission [{$key}]")
                ->and($registry->isUserOnly($key))->toBeFalse("User-only permission [{$key}] in a role");
        }
    }
});

it('gives Super Admin every permission a role may hold and nothing user-only', function (): void {
    $registry = resolve(PermissionRegistry::class);
    $roles = resolve(SchoolRoles::class);
    $superAdmin = $roles->permissions(SchoolRole::SuperAdmin);

    $expected = array_values(array_filter($registry->keys(), static fn (string $key): bool => ! $registry->isUserOnly($key)));

    expect($superAdmin)->toBe($expected)
        ->and($superAdmin)->not->toContain('wawancara.view', 'wawancara.edit');

    foreach (SchoolRole::cases() as $role) {
        expect(array_diff($roles->permissions($role), $superAdmin))->toBe([]);
    }
});

it('keeps the technical and admin-management permissions for Super Admin', function (): void {
    $roles = resolve(SchoolRoles::class);

    foreach (SchoolRole::cases() as $role) {
        if ($role === SchoolRole::SuperAdmin) {
            continue;
        }

        expect($roles->permissions($role))->not->toContain('pengguna.kelola-admin', 'sistem.keamanan', 'sistem.modul');
    }
});

it('gives the read-only and narrow roles only what they need', function (): void {
    $roles = resolve(SchoolRoles::class);

    expect($roles->permissions(SchoolRole::PetugasTes))->toBe(['dasbor.view', 'tes.kehadiran', 'nilai.input'])
        ->and($roles->permissions(SchoolRole::PetugasPerlengkapan))->toBe(['dasbor.view', 'perlengkapan.view', 'perlengkapan.serahkan', 'perlengkapan.stok'])
        ->and($roles->permissions(SchoolRole::Pimpinan))->each->toMatch('/\.(view|export|keuangan)$/')
        ->and($roles->permissions(SchoolRole::Bendahara))->toContain('pembayaran.terima', 'laporan.keuangan')
        ->and($roles->permissions(SchoolRole::AdminSekolah))->toContain('pengguna.edit', 'pengaturan.sekolah', 'asisten.atur')
        ->and($roles->permissions(SchoolRole::AdminSekolah))->not->toContain('asisten.ai');
});

it('has a label and a plain description for every role', function (SchoolRole $role): void {
    expect($role->label())->not->toBe('')
        ->and($role->description())->toEndWith('.');
})->with(SchoolRole::cases());
