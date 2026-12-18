<?php

declare(strict_types=1);

namespace App\Auth\Roles;

/**
 * The school roles of D-130 (D-208). The value is the role name stored in the school's `roles` table; the label is
 * what staff see. Permissions per role: SchoolRoles. Checks are by permission, never by role name.
 */
enum SchoolRole: string
{
    case SuperAdmin = 'super-admin';
    case AdminSekolah = 'admin-sekolah';
    case Panitia = 'panitia';
    case Bendahara = 'bendahara';
    case Pimpinan = 'pimpinan';
    case PetugasPerlengkapan = 'petugas-perlengkapan';
    case PetugasTes = 'petugas-tes';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::AdminSekolah => 'Admin Sekolah',
            self::Panitia => 'Panitia',
            self::Bendahara => 'Bendahara',
            self::Pimpinan => 'Pimpinan',
            self::PetugasPerlengkapan => 'Petugas Perlengkapan',
            self::PetugasTes => 'Petugas Tes',
        };
    }

    /**
     * One plain sentence about what the role does, shown when a role is chosen for a user.
     */
    public function description(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Pengelola sistem. Akses penuh, termasuk pengaturan teknis.',
            self::AdminSekolah => 'Mengatur data sekolah, tahun ajaran, kelas, gelombang, jadwal tes, pengguna, dan semua data pendaftar.',
            self::Panitia => 'Mengurus pekerjaan panitia: membantu pendaftaran, memeriksa berkas, kartu, kehadiran tes, daftar ulang, perlengkapan, dan pesan dari orang tua.',
            self::Bendahara => 'Mencatat pembayaran, potongan, dan cicilan, lalu mengunduh laporan keuangan.',
            self::Pimpinan => 'Melihat dasbor, statistik, dan laporan. Tidak bisa mengubah data.',
            self::PetugasPerlengkapan => 'Menyerahkan perlengkapan kepada murid dan mencatat stok barang.',
            self::PetugasTes => 'Mencatat kehadiran tes dan mengisi nilai.',
        };
    }
}
