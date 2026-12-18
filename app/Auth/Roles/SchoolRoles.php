<?php

declare(strict_types=1);

namespace App\Auth\Roles;

use App\Platform\Permissions\PermissionRegistry;
use InvalidArgumentException;

/**
 * The permissions of each school role (D-130, D-208). Roles live in code: RoleSynchronizer writes them into every
 * school database; schools assign roles to users but do not edit them. Entries are permission keys from the
 * PermissionRegistry or `module.*` for every key of a module. Super Admin holds every permission a role may hold;
 * the interview permissions (`wawancara.*`, user-only) are never part of a role and are granted per user.
 */
final readonly class SchoolRoles
{
    /**
     * @var array<string, list<string>>
     */
    private const array GRANTS = [
        'admin-sekolah' => [
            'dasbor.view', 'pengaturan.*', 'pengguna.view', 'pengguna.create', 'pengguna.edit', 'pengguna.delete',
            'audit.view', 'pendaftar.*', 'kartu.*', 'referensi.*', 'tes.*', 'nilai.*', 'pengumuman.*', 'pesan.*',
            'daftar-ulang.*', 'pembayaran.*', 'perlengkapan.*', 'laporan.*', 'situs.*', 'analitik.*', 'chat.*',
            'asisten.atur',
        ],
        'panitia' => [
            'dasbor.view', 'pendaftar.view', 'pendaftar.create', 'pendaftar.edit', 'pendaftar.verifikasi',
            'kartu.cetak', 'chat.balas', 'tes.kehadiran', 'nilai.input', 'pesan.kirim', 'daftar-ulang.proses',
            'daftar-ulang.view', 'perlengkapan.view', 'perlengkapan.serahkan',
        ],
        'bendahara' => [
            'dasbor.view', 'pendaftar.view', 'pembayaran.view', 'pembayaran.terima', 'pembayaran.setujui',
            'pembayaran.atur', 'laporan.keuangan',
        ],
        'pimpinan' => [
            'dasbor.view', 'pendaftar.view', 'laporan.view', 'laporan.export', 'laporan.keuangan', 'analitik.view',
            'daftar-ulang.view',
        ],
        'petugas-perlengkapan' => [
            'dasbor.view', 'perlengkapan.view', 'perlengkapan.serahkan', 'perlengkapan.stok',
        ],
        'petugas-tes' => [
            'dasbor.view', 'tes.kehadiran', 'nilai.input',
        ],
    ];

    public function __construct(private PermissionRegistry $registry) {}

    /**
     * Permission keys of a role, in registry order.
     *
     * @return list<string>
     */
    public function permissions(SchoolRole $role): array
    {
        if ($role === SchoolRole::SuperAdmin) {
            return array_values(array_filter(
                $this->registry->keys(),
                fn (string $key): bool => ! $this->registry->isUserOnly($key),
            ));
        }

        $wanted = [];

        foreach (self::GRANTS[$role->value] as $entry) {
            foreach ($this->expand($entry) as $key) {
                $wanted[$key] = true;
            }
        }

        return array_values(array_filter($this->registry->keys(), fn (string $key): bool => isset($wanted[$key])));
    }

    /**
     * Every role with its permission keys, keyed by role name.
     *
     * @return array<string, list<string>>
     */
    public function all(): array
    {
        $roles = [];

        foreach (SchoolRole::cases() as $role) {
            $roles[$role->value] = $this->permissions($role);
        }

        return $roles;
    }

    /**
     * @return list<string>
     */
    private function expand(string $entry): array
    {
        if (! str_ends_with($entry, '.*')) {
            if (! $this->registry->has($entry)) {
                throw new InvalidArgumentException("Role permission [{$entry}] is not in the PermissionRegistry.");
            }

            return [$entry];
        }

        $module = substr($entry, 0, -2);
        $keys = array_values(array_filter(
            $this->registry->keys(),
            fn (string $key): bool => $this->registry->module($key) === $module && ! $this->registry->isUserOnly($key),
        ));

        if ($keys === []) {
            throw new InvalidArgumentException("Role permission [{$entry}] matches no key in the PermissionRegistry.");
        }

        return $keys;
    }
}
