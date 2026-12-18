<?php

declare(strict_types=1);

namespace App\Platform\Modules\Contracts;

/**
 * A feature module (D-185). Each module is switched on or off per school with a Pennant feature named
 * `module:<key>`, limited by the school's plan. Core modules are always on.
 */
interface Module
{
    /**
     * Stable key, lower case with hyphens (`pendaftaran`, `daftar-ulang`); also the permission prefix.
     */
    public function key(): string;

    /**
     * Indonesian name shown to staff.
     */
    public function label(): string;

    /**
     * Core modules (Pengaturan, Pengguna, Profil, Panduan, Riwayat) cannot be switched off.
     */
    public function isCore(): bool;

    /**
     * Permission keys (`modul.aksi`) with Indonesian labels; each must be in the PermissionRegistry.
     *
     * @return array<string, string>
     */
    public function permissions(): array;

    /**
     * @return list<MenuItem>
     */
    public function menu(): array;

    /**
     * @return list<GuideSection>
     */
    public function guideSections(): array;
}
