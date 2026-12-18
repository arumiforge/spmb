<?php

declare(strict_types=1);

namespace App\Platform\Permissions;

use InvalidArgumentException;

/**
 * Every permission a school role can hold, with its Indonesian label (D-021, D-130, D-185). Modules declare the
 * permissions they use (Module::permissions()); each key must be listed here, so the role editor and the seeders
 * see one complete list. Keys are `modul.aksi`: lower case, words joined by hyphens, one dot.
 *
 * Platform-level work (server status, backups: D-165, D-203) is not a school permission and is not listed.
 * `wawancara.*` is in no role; it is granted per user (D-126, D-130).
 */
final class PermissionRegistry
{
    public const string FORMAT = '/^[a-z]+(?:-[a-z]+)*\.[a-z]+(?:-[a-z]+)*$/';

    /**
     * @var array<string, string>
     */
    private const array PERMISSIONS = [
        'dasbor.view' => 'Membuka dasbor',

        'sistem.modul' => 'Menyalakan atau mematikan fitur',
        'sistem.pengaturan' => 'Mengatur pengaturan teknis sekolah (pengiriman pesan, PDF, ukuran berkas, pengecekan robot)',
        'sistem.log' => 'Melihat log sistem',
        'sistem.keamanan' => 'Mengatur keamanan (verifikasi dua langkah per peran) dan akses bantuan tim Arumi Studios',
        // R9 (D-230): the school's own subscription page; Super Admin only (no other role gets `sistem.*`).
        'sistem.langganan' => 'Melihat paket langganan sekolah dan tagihannya, serta mengirim bukti pembayaran',

        'pengaturan.sekolah' => 'Mengubah identitas dan tampilan sekolah',
        'pengaturan.pendaftaran' => 'Mengatur tahun ajaran, kelas, gelombang, dan berkas wajib',

        'pengguna.view' => 'Melihat daftar pengguna',
        'pengguna.create' => 'Menambah pengguna',
        'pengguna.edit' => 'Mengubah pengguna',
        'pengguna.delete' => 'Menghapus pengguna',
        'pengguna.kelola-admin' => 'Mengelola akun Super Admin',

        'audit.view' => 'Melihat riwayat perubahan data',

        'pendaftar.view' => 'Melihat data pendaftar',
        'pendaftar.create' => 'Menambah pendaftar lewat formulir cadangan',
        'pendaftar.edit' => 'Mengubah data pendaftar',
        'pendaftar.delete' => 'Menghapus data pendaftar',
        'pendaftar.verifikasi' => 'Memeriksa berkas dan mencatat berkas kertas yang diterima',
        'pendaftar.export' => 'Mengunduh data pendaftar (Excel/PDF)',
        'pendaftar.import' => 'Mengunggah data pendaftar dari Excel',

        'kartu.cetak' => 'Mencetak dan memeriksa kartu pendaftaran',

        'referensi.kelola' => 'Mengelola daftar sekolah asal dan mengimpor data sekolah',

        'tes.atur' => 'Mengatur jadwal, ruang, dan kuota tes',
        'tes.kehadiran' => 'Mencatat kehadiran dan menjadwalkan ulang tes',

        'nilai.input' => 'Mengisi nilai tes',
        'nilai.setujui' => 'Menyetujui dan mengumumkan nilai tes',
        'nilai.atur' => 'Mengatur komponen nilai tes',

        'pengumuman.kelola' => 'Menulis pengumuman dan hasil seleksi',
        'pengumuman.setujui' => 'Menyetujui dan menerbitkan pengumuman',

        'pesan.kirim' => 'Mengirim pesan WhatsApp kepada orang tua',
        'pesan.atur' => 'Mengatur templat dan layanan pengiriman WhatsApp',

        'daftar-ulang.proses' => 'Memproses daftar ulang: mencari murid, mencatat berkas asli, dan mengonfirmasi daftar ulang',
        'daftar-ulang.view' => 'Melihat daftar dan rekap daftar ulang, lalu mengunduhnya',
        'daftar-ulang.setujui' => 'Menyetujui pengecualian daftar ulang dan wawancara, serta membuka lagi daftar ulang yang sudah dikonfirmasi',

        'wawancara.view' => 'Melihat hasil wawancara orang tua (pekerjaan dan penghasilan)',
        'wawancara.edit' => 'Mengisi wawancara orang tua (pekerjaan dan penghasilan)',

        'pembayaran.view' => 'Melihat tagihan dan pembayaran',
        'pembayaran.terima' => 'Mencatat pembayaran dan mencetak kuitansi',
        'pembayaran.setujui' => 'Menyetujui koreksi dan pengembalian dana',
        'pembayaran.atur' => 'Mengatur biaya, potongan, dan beasiswa',

        'perlengkapan.view' => 'Melihat daftar perlengkapan murid',
        'perlengkapan.serahkan' => 'Mencatat penyerahan dan pengembalian perlengkapan',
        'perlengkapan.stok' => 'Mencatat stok perlengkapan masuk, keluar, dan koreksi',
        'perlengkapan.atur' => 'Mengatur barang, ukuran, dan paket perlengkapan',

        'laporan.view' => 'Melihat laporan dan statistik',
        'laporan.export' => 'Mengunduh laporan',
        'laporan.keuangan' => 'Melihat dan mengunduh laporan keuangan',

        'situs.kelola' => 'Mengubah isi halaman website dan pengumuman',
        'analitik.view' => 'Melihat statistik pengunjung website',
        'chat.balas' => 'Membalas pesan di layanan chat',

        'asisten.atur' => 'Mengatur Tanya Asisten (tampil di website, sapaan, pilihan cepat) dan melihat pertanyaan pengunjung',
        'asisten.ai' => 'Mengatur koneksi AI Tanya Asisten (penyedia, API key, batas pemakaian)',
    ];

    /**
     * Permissions granted per user only, never through a role (D-126, D-130).
     *
     * @var list<string>
     */
    private const array USER_ONLY = ['wawancara.view', 'wawancara.edit'];

    /**
     * @return array<string, string>
     */
    public function all(): array
    {
        return self::PERMISSIONS;
    }

    /**
     * @return list<string>
     */
    public function keys(): array
    {
        return array_keys(self::PERMISSIONS);
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, self::PERMISSIONS);
    }

    public function label(string $key): string
    {
        return self::PERMISSIONS[$key] ?? throw new InvalidArgumentException("Unknown permission [{$key}].");
    }

    /**
     * Module (prefix) of a permission key: `daftar-ulang.proses` → `daftar-ulang`.
     */
    public function module(string $key): string
    {
        return explode('.', $key, 2)[0];
    }

    /**
     * Permissions grouped by module, in registry order.
     *
     * @return array<string, array<string, string>>
     */
    public function grouped(): array
    {
        $groups = [];

        foreach (self::PERMISSIONS as $key => $label) {
            $groups[$this->module($key)][$key] = $label;
        }

        return $groups;
    }

    public function isUserOnly(string $key): bool
    {
        return in_array($key, self::USER_ONLY, true);
    }

    /**
     * Throws when a module declares a key that is not in the registry or whose label differs.
     *
     * @param  array<string, string>  $declared
     */
    public function assertKnown(array $declared, string $module): void
    {
        foreach ($declared as $key => $label) {
            if (! $this->has($key)) {
                throw new InvalidArgumentException("Module [{$module}] declares unknown permission [{$key}]; add it to the PermissionRegistry.");
            }

            if ($label !== self::PERMISSIONS[$key]) {
                throw new InvalidArgumentException("Module [{$module}] labels permission [{$key}] differently from the PermissionRegistry.");
            }
        }
    }
}
