<?php

declare(strict_types=1);

/**
 * Pendaftaran rules: why the public form is closed (D-243), the next opening, the neutral duplicate hint (D-045) and
 * the robot check (Turnstile, D-240). English keys, friendly values (spmb-copy); id, en and ar carry the same keys.
 */
return [
    'closed' => [
        'online_closed' => 'Pendaftaran online sedang ditutup. Silakan datang ke sekolah atau hubungi panitia.',
        'gate' => 'Pendaftaran online belum bisa dipakai saat ini. Silakan hubungi panitia sekolah.',
        'no_academic_year' => 'Pendaftaran belum dibuka. Sekolah sedang menyiapkan tahun ajaran baru.',
        'no_open_wave' => 'Saat ini belum ada gelombang pendaftaran yang dibuka.',
        'wave_full' => 'Kuota gelombang ini sudah penuh.',
        'plan_limit' => 'Pendaftaran online tahun ini sudah mencapai batasnya. Silakan hubungi panitia sekolah.',
        'numbers_exhausted' => 'Nomor pendaftaran sedang habis. Panitia sedang memperbaikinya. Silakan coba lagi nanti.',
    ],
    'nextOpening' => 'Pendaftaran berikutnya dibuka :date pukul :time :zone.',
    'zone' => [
        'Asia_Jakarta' => 'WIB',
        'Asia_Makassar' => 'WITA',
        'Asia_Jayapura' => 'WIT',
    ],
    'duplicate' => [
        'hint' => 'Data ini mirip dengan pendaftaran yang sudah ada. Jika Anda pernah mendaftar, cek dulu di halaman Cek Status.',
    ],
    'turnstile' => [
        'required' => 'Tunggu sebentar sampai pengecekan keamanan selesai, lalu kirim lagi.',
        'failed' => 'Pengecekan keamanan belum berhasil. Muat ulang halaman, lalu coba lagi.',
    ],
];
