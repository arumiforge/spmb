<?php

declare(strict_types=1);

/**
 * This file is part of CodeIgniter Shield.
 *
 * (c) CodeIgniter Foundation <admin@codeigniter.com>
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 */

namespace Config;

use CodeIgniter\Shield\Config\AuthGroups as ShieldAuthGroups;

class AuthGroups extends ShieldAuthGroups
{
    /**
     * Scopes no role receives through the matrix, not even Super Admin:
     * granted per user (D-126, D-130).
     *
     * @var list<string>
     */
    public const PER_USER_SCOPES = ['wawancara'];

    /**
     * --------------------------------------------------------------------
     * Default Group
     * --------------------------------------------------------------------
     * Public registration is disabled; accounts are created by an admin who
     * picks the role. This fallback is the least-privileged staff role.
     */
    public string $defaultGroup = 'panitia';

    /**
     * --------------------------------------------------------------------
     * Groups (roles)
     * --------------------------------------------------------------------
     * Titles and descriptions are shown to school staff, so they are in
     * plain Indonesian. See docs/requirements.md section 1.
     *
     * Roles of D-130: Super Admin (the developer's technical account), Admin
     * Sekolah, Panitia, Bendahara, Pimpinan, Petugas Perlengkapan and Petugas
     * Tes; a user may hold several. Siswa is the no-password applicant access,
     * not a Shield group (D-052). The interview permission (wawancara.*) is in
     * no role: it is granted per user.
     *
     * @var array<string, array<string, string>>
     */
    public array $groups = [
        'superadmin' => [
            'title'       => 'Super Admin',
            'description' => 'Pengelola sistem. Akses penuh, termasuk pengaturan teknis.',
        ],
        'admin' => [
            'title'       => 'Admin Sekolah',
            'description' => 'Mengatur data sekolah, tahun ajaran, kelas, gelombang, jadwal tes, pengguna, dan semua data pendaftar.',
        ],
        'panitia' => [
            'title'       => 'Panitia',
            'description' => 'Mengurus pekerjaan panitia: membantu pendaftaran, memeriksa berkas, kartu, kehadiran tes, daftar ulang, perlengkapan, dan pesan dari orang tua.',
        ],
        'bendahara' => [
            'title'       => 'Bendahara',
            'description' => 'Mencatat pembayaran, potongan, dan cicilan, lalu mengunduh laporan keuangan.',
        ],
        'pimpinan' => [
            'title'       => 'Pimpinan',
            'description' => 'Melihat dasbor, statistik, dan laporan. Tidak bisa mengubah data.',
        ],
        'petugas_perlengkapan' => [
            'title'       => 'Petugas Perlengkapan',
            'description' => 'Menyerahkan perlengkapan kepada murid dan mencatat stok barang.',
        ],
        'petugas_tes' => [
            'title'       => 'Petugas Tes',
            'description' => 'Mencatat kehadiran tes dan mengisi nilai.',
        ],
    ];

    /**
     * --------------------------------------------------------------------
     * Permissions
     * --------------------------------------------------------------------
     * Keys are "<module>.<action>". Modules declare their own keys here when
     * they are added. Descriptions are shown to admins in Indonesian.
     */
    public array $permissions = [
        'dasbor.view' => 'Membuka dasbor',

        'sistem.modul'    => 'Menyalakan atau mematikan fitur',
        'sistem.cadangan' => 'Membuat dan memulihkan cadangan data',
        'sistem.log'      => 'Melihat log sistem',
        'sistem.keamanan' => 'Mengatur kebijakan keamanan (verifikasi dua langkah per peran)',
        'sistem.server'   => 'Melihat kondisi server (batas unggah, versi PHP, ruang disk)',

        'pengaturan.sekolah'     => 'Mengubah identitas dan tampilan sekolah',
        'pengaturan.pendaftaran' => 'Mengatur tahun ajaran, kelas, gelombang, dan berkas wajib',

        'pengguna.view'         => 'Melihat daftar pengguna',
        'pengguna.create'       => 'Menambah pengguna',
        'pengguna.edit'         => 'Mengubah pengguna',
        'pengguna.delete'       => 'Menghapus pengguna',
        'pengguna.kelola-admin' => 'Mengelola akun Super Admin',

        'audit.view' => 'Melihat riwayat perubahan data',

        'pendaftar.view'       => 'Melihat data pendaftar',
        'pendaftar.create'     => 'Menambah pendaftar lewat formulir cadangan',
        'pendaftar.edit'       => 'Mengubah data pendaftar',
        'pendaftar.delete'     => 'Menghapus data pendaftar',
        'pendaftar.verifikasi' => 'Memeriksa berkas dan mencatat berkas kertas yang diterima',
        'pendaftar.export'     => 'Mengunduh data pendaftar (Excel/PDF)',
        'pendaftar.import'     => 'Mengunggah data pendaftar dari Excel',

        'kartu.cetak' => 'Mencetak dan memeriksa kartu pendaftaran',

        'referensi.kelola' => 'Mengelola daftar sekolah asal dan mengimpor data sekolah',

        'tes.atur'      => 'Mengatur jadwal, ruang, dan kuota tes',
        'tes.kehadiran' => 'Mencatat kehadiran dan menjadwalkan ulang tes',

        'nilai.input'   => 'Mengisi nilai tes',
        'nilai.setujui' => 'Menyetujui dan mengumumkan nilai tes',
        'nilai.atur'    => 'Mengatur komponen nilai tes',

        'pengumuman.kelola'  => 'Menulis pengumuman dan hasil seleksi',
        'pengumuman.setujui' => 'Menyetujui dan menerbitkan pengumuman',

        'pesan.kirim' => 'Mengirim pesan WhatsApp kepada orang tua',
        'pesan.atur'  => 'Mengatur templat dan layanan pengiriman WhatsApp',

        'daftar-ulang.proses'  => 'Memproses daftar ulang: mencari murid, mencatat berkas asli, dan mengonfirmasi daftar ulang',
        'daftar-ulang.view'    => 'Melihat daftar dan rekap daftar ulang, lalu mengunduhnya',
        'daftar-ulang.setujui' => 'Menyetujui pengecualian daftar ulang dan wawancara, serta membuka lagi daftar ulang yang sudah dikonfirmasi',

        // D-126: in no role; granted per user (D-130).
        'wawancara.view' => 'Melihat hasil wawancara orang tua (pekerjaan dan penghasilan)',
        'wawancara.edit' => 'Mengisi wawancara orang tua (pekerjaan dan penghasilan)',

        'pembayaran.view'    => 'Melihat tagihan dan pembayaran',
        'pembayaran.terima'  => 'Mencatat pembayaran dan mencetak kuitansi',
        'pembayaran.setujui' => 'Menyetujui koreksi dan pengembalian dana',
        'pembayaran.atur'    => 'Mengatur biaya, potongan, dan beasiswa',

        'perlengkapan.view'     => 'Melihat daftar perlengkapan murid',
        'perlengkapan.serahkan' => 'Mencatat penyerahan dan pengembalian perlengkapan',
        'perlengkapan.stok'     => 'Mencatat stok perlengkapan masuk, keluar, dan koreksi',
        'perlengkapan.atur'     => 'Mengatur barang, ukuran, dan paket perlengkapan',

        'laporan.view'     => 'Melihat laporan dan statistik',
        'laporan.export'   => 'Mengunduh laporan',
        'laporan.keuangan' => 'Melihat dan mengunduh laporan keuangan',

        'situs.kelola'  => 'Mengubah isi halaman website dan pengumuman',
        'analitik.view' => 'Melihat statistik pengunjung website',
        'chat.balas'    => 'Membalas pesan di layanan chat',

        'asisten.atur' => 'Mengatur Tanya Asisten (tampil di website, sapaan, pilihan cepat) dan melihat pertanyaan pengunjung',
        'asisten.ai'   => 'Mengatur koneksi AI Tanya Asisten (penyedia, API key, batas pemakaian)',
    ];

    /**
     * --------------------------------------------------------------------
     * Permissions Matrix
     * --------------------------------------------------------------------
     */
    public array $matrix = [
        'superadmin' => [
            'dasbor.*', 'sistem.*', 'pengaturan.*', 'pengguna.*', 'audit.*',
            'pendaftar.*', 'kartu.*', 'referensi.*', 'tes.*', 'nilai.*', 'pengumuman.*', 'pesan.*',
            'daftar-ulang.*', 'pembayaran.*', 'perlengkapan.*',
            'laporan.*', 'situs.*', 'analitik.*', 'chat.*', 'asisten.*',
        ],
        'admin' => [
            'dasbor.view', 'pengaturan.*',
            'pengguna.view', 'pengguna.create', 'pengguna.edit', 'pengguna.delete',
            'audit.view',
            'pendaftar.*', 'kartu.*', 'referensi.*', 'tes.*', 'nilai.*', 'pengumuman.*', 'pesan.*',
            'daftar-ulang.*', 'pembayaran.*', 'perlengkapan.*',
            'laporan.*', 'situs.*', 'analitik.*', 'chat.*', 'asisten.atur',
        ],
        'panitia' => [
            'dasbor.view', 'pendaftar.view', 'pendaftar.create', 'pendaftar.edit',
            'pendaftar.verifikasi', 'kartu.cetak', 'chat.balas',
            // D-051, D-063: one committee role for registration, test attendance, re-registration and equipment.
            'tes.kehadiran', 'nilai.input', 'pesan.kirim', 'daftar-ulang.proses', 'daftar-ulang.view',
            'perlengkapan.view', 'perlengkapan.serahkan',
        ],
        'bendahara' => [
            'dasbor.view', 'pendaftar.view',
            'pembayaran.view', 'pembayaran.terima', 'pembayaran.setujui', 'pembayaran.atur',
            'laporan.keuangan',
        ],
        'pimpinan' => [
            'dasbor.view', 'pendaftar.view', 'laporan.view', 'laporan.export', 'laporan.keuangan', 'analitik.view',
            'daftar-ulang.view',
        ],
        'petugas_perlengkapan' => [
            'dasbor.view', 'perlengkapan.view', 'perlengkapan.serahkan', 'perlengkapan.stok',
        ],
        'petugas_tes' => [
            'dasbor.view', 'tes.kehadiran', 'nilai.input',
        ],
    ];
}
