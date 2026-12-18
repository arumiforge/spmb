<?php

declare(strict_types=1);

/**
 * Error pages on a school's site (the Inertia page Error): one title and text per HTTP status.
 * Every text says what happened and what to do next. Friendly Indonesian, see the spmb-copy skill.
 */
return [
    '403' => [
        'title' => 'Anda tidak memiliki akses ke halaman ini',
        'text' => 'Halaman ini hanya untuk petugas tertentu. Kalau Anda merasa perlu membukanya, hubungi panitia SPMB.',
    ],
    '404' => [
        'title' => 'Halaman tidak ditemukan',
        'text' => 'Alamatnya mungkin salah ketik, atau halamannya sudah dipindah. Kembali ke beranda, lalu cari lewat menu.',
    ],
    '419' => [
        'title' => 'Halaman ini sudah terlalu lama dibuka',
        'text' => 'Demi keamanan, isian Anda belum terkirim. Muat ulang halaman, lalu kirim lagi.',
    ],
    '429' => [
        'title' => 'Terlalu banyak percobaan',
        'text' => 'Tunggu sekitar satu menit, lalu coba lagi.',
    ],
    '500' => [
        'title' => 'Ada masalah di sistem kami',
        'text' => 'Ini bukan kesalahan Anda. Coba lagi beberapa saat lagi. Kalau masih belum berhasil, hubungi panitia SPMB.',
    ],
    '503' => [
        'title' => 'Situs sedang dirawat',
        'text' => 'Kami sedang merapikan situs ini. Silakan buka lagi beberapa saat lagi.',
    ],
    'code' => 'Kode {0}',
    'readGuide' => 'Baca Panduan',
    'backHome' => 'Kembali ke Beranda',
    'back' => 'Kembali',
    'reload' => 'Muat Ulang Halaman',
];
