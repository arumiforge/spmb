<?php

declare(strict_types=1);

/**
 * TesPengaturan: the "Pengaturan Tes" page (D-060, D-062, `tes.atur`). Field labels come from the settings catalogue;
 * this file holds the title, help and messages. id, en and ar carry the same keys.
 */
return [
    'title' => 'Pengaturan Tes',
    'description' => 'Atur siapa saja yang dijadwalkan tes, apakah calon murid bisa melihat jadwalnya, dan petunjuk yang mereka baca.',
    'whoSection' => 'Siapa yang ikut tes',
    'applicantSection' => 'Yang dilihat calon murid',
    'statuses' => [
        'registered' => 'Terdaftar (berkas belum diperiksa)',
        'verified' => 'Terverifikasi (berkas sudah diperiksa)',
    ],
    'help' => [
        'eligible_statuses' => 'Hanya calon murid dengan status ini yang bisa diberi jadwal tes. Pilih paling sedikit satu.',
        'require_complete_documents' => 'Jika dinyalakan, calon murid yang berkasnya belum lengkap tidak diberi jadwal.',
        'schedule_visible' => 'Jika dimatikan, calon murid tidak melihat jadwal di halaman status dan kartu pendaftaran.',
        'instructions' => 'Tampil di bawah jadwal tes, misalnya barang yang perlu dibawa. Isi dulu bahasa Indonesia.',
    ],
    'errors' => [
        'statuses' => 'Pilih paling sedikit satu status.',
    ],
];
