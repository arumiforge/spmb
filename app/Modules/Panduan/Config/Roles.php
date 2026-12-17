<?php

/**
 * Guide audiences: URL slug => title, short description, Shield group (null = public), Hugeicons icon name
 * (`hugeicon`: the React pages show it; the PHP icon() names in resources/icons.json do not apply).
 * Roles per D-130: calon murid (Siswa), Admin Sekolah, Panitia, Pimpinan, Bendahara, Petugas Tes, Petugas
 * Perlengkapan; plus Super Admin. Guide files are named after the slug (Guide/<slug>.md); "semua-petugas.md"
 * is added to every staff guide. `permissions` (optional): users holding any of them also read the guide; used by
 * Pewawancara, a per-user permission and not a role (D-126, D-130, D-160).
 */
return [
    'calon-murid'          => ['title' => 'Calon Murid dan Orang Tua', 'description' => 'Cara mendaftar, mengunggah berkas, dan mencetak kartu.', 'group' => null, 'hugeicon' => 'school'],
    'admin-sekolah'        => ['title' => 'Admin Sekolah', 'description' => 'Mengatur identitas sekolah, pengguna, dan pendaftaran.', 'group' => 'admin', 'hugeicon' => 'setting-01'],
    'panitia'              => ['title' => 'Panitia', 'description' => 'Mendaftarkan calon murid, memeriksa berkas, mencetak kartu, mencatat kehadiran tes, daftar ulang, dan seragam.', 'group' => 'panitia', 'hugeicon' => 'clipboard'],
    'pimpinan'             => ['title' => 'Pimpinan', 'description' => 'Melihat perkembangan pendaftaran, data pendaftar, statistik, dan pengunjung website.', 'group' => 'pimpinan', 'hugeicon' => 'crown'],
    'bendahara'            => ['title' => 'Bendahara', 'description' => 'Melihat data pendaftar. Halaman pembayaran sedang disiapkan.', 'group' => 'bendahara', 'hugeicon' => 'wallet-01'],
    'petugas-tes'          => ['title' => 'Petugas Tes', 'description' => 'Mencatat kehadiran peserta di setiap sesi tes.', 'group' => 'petugas_tes', 'hugeicon' => 'test-tube-01'],
    'petugas-perlengkapan' => ['title' => 'Petugas Perlengkapan', 'description' => 'Membuka dasbor. Halaman seragam dan perlengkapan sedang disiapkan.', 'group' => 'petugas_perlengkapan', 'hugeicon' => 'package'],
    'pewawancara'          => ['title' => 'Pewawancara', 'description' => 'Mewawancarai orang tua saat daftar ulang dan menjaga kerahasiaan datanya.', 'group' => 'pewawancara', 'permissions' => ['wawancara.view', 'wawancara.edit'], 'hugeicon' => 'bubble-chat-question'],
    'super-admin'          => ['title' => 'Super Admin', 'description' => 'Pengaturan teknis dan keamanan sistem.', 'group' => 'superadmin', 'hugeicon' => 'security-check'],
];
