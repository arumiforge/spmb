<?php

declare(strict_types=1);

/**
 * Sending the public form and the finish page (D-241). English keys, friendly values (spmb-copy); id, en and ar carry
 * the same keys. `page.*` and `again.*` are read by the page (`{name}` placeholders); the rest by the server (`:name`).
 * `confirm.text` is the binding text stored with the built-in tick: change its meaning only together with
 * SubmitRegistration::DATA_CORRECT_VERSION.
 */
return [
    'title' => 'Pendaftaran terkirim',
    'sent' => 'Pendaftaran berhasil dikirim.',
    'confirm' => [
        'text' => 'Saya menyatakan bahwa data yang saya isikan benar.',
    ],
    'errors' => [
        'none' => 'Formulir pendaftaran belum dimulai. Silakan mulai dari halaman pendaftaran.',
        'expired' => 'Waktu pengisian sudah habis. Silakan mulai lagi dari halaman pendaftaran.',
        'sent' => 'Pendaftaran ini sudah terkirim. Anda tidak perlu mengirim lagi.',
        'check' => 'Ada data yang perlu diperbaiki. Silakan periksa lagi.',
        'incomplete' => 'Ada yang perlu dilengkapi di langkah ":step".',
        'document' => 'Unggah :name dulu.',
        'confirm' => 'Centang pernyataan bahwa data yang Anda isi sudah benar.',
        'wave' => 'Gelombang pendaftaran sudah berganti. Silakan mulai lagi dari halaman pendaftaran.',
        'classFull' => 'Maaf, kelas :class sudah penuh. Silakan pilih kelas lain.',
    ],
    'page' => [
        'heading' => 'Pendaftaran berhasil dikirim',
        'lead' => 'Terima kasih. Data pendaftaran sudah kami terima.',
        'number' => 'Nomor pendaftaran',
        'name' => 'Nama calon murid',
        'class' => 'Kelas pilihan',
        'wave' => 'Gelombang',
        'save' => 'Simpan nomor ini. Anda bisa memotret layar atau mencatatnya.',
        'linkTitle' => 'Tautan pribadi Anda',
        'linkText' => 'Lewat tautan ini Anda bisa melihat perkembangan pendaftaran. Tautan ini hanya muncul sekali. Simpan baik-baik dan jangan dibagikan ke orang lain.',
        'copy' => 'Salin tautan',
        'copied' => 'Tautan sudah disalin.',
        'nextTitle' => 'Langkah berikutnya',
        'status' => 'Cek Status',
        'home' => 'Kembali ke beranda',
    ],
    'again' => [
        'title' => 'Pendaftaran sudah terkirim',
        'heading' => 'Pendaftaran sudah terkirim',
        'text' => 'Pendaftaran dari perangkat ini sudah terkirim. Nomor dan tautan pribadi hanya ditampilkan sekali, tepat setelah dikirim.',
        'link' => 'Untuk melihat perkembangannya, buka tautan pribadi yang sudah Anda simpan.',
        'status' => 'Untuk melihat perkembangannya, buka tautan pribadi yang sudah Anda simpan atau gunakan Cek Status.',
    ],
    'steps' => [
        'documents' => [
            'title' => 'Pemeriksaan berkas',
            'text' => 'Panitia memeriksa berkas Anda. Jika ada yang perlu diperbaiki, Anda akan diberi tahu.',
        ],
        'test' => [
            'title' => 'Tes',
            'text' => 'Jadwal tes akan diumumkan. Pantau lewat tautan pribadi Anda.',
        ],
        'interview' => [
            'title' => 'Wawancara',
            'text' => 'Panitia akan menyampaikan jadwal wawancara.',
        ],
        'announcement' => [
            'title' => 'Pengumuman',
            'text' => 'Hasil seleksi diumumkan sesuai jadwal sekolah.',
        ],
        'reregistration' => [
            'title' => 'Daftar ulang',
            'text' => 'Jika diterima, lakukan daftar ulang sesuai jadwal.',
        ],
    ],
];
