<?php

declare(strict_types=1);

/**
 * The portal's front page on a central host (`/`, `/en`, `/ar`; D-166, D-167). Indonesian is the base; English and
 * Arabic override it (missing keys fall back to Indonesian). Never name a school here (D-165).
 */
return [
    'title' => ':name: penerimaan murid baru untuk sekolah Anda',

    'nav' => [
        'home' => 'Beranda',
        'features' => 'Fitur',
        'join' => 'Cara bergabung',
        'contact' => 'Kontak',
        'register' => 'Daftarkan sekolah',
    ],

    'hero' => [
        'eyebrow' => 'Sistem Penerimaan Murid Baru',
        'heading' => 'Penerimaan murid baru yang mudah, untuk sekolah Anda',
        'lead' => 'Satu tempat untuk membuka pendaftaran, memeriksa berkas, menjadwalkan tes, sampai mengumumkan hasil. Orang tua cukup mendaftar dari ponsel, tanpa perlu membuat akun.',
        'register' => 'Daftarkan sekolah Anda',
        'features' => 'Lihat fitur',
        'parents' => 'Calon murid atau orang tua? Buka situs sekolah yang Anda tuju untuk mendaftar.',
    ],

    'features' => [
        'title' => 'Yang sekolah Anda dapatkan',
        'lead' => 'Semua yang dibutuhkan panitia, dari pendaftaran dibuka sampai murid baru diterima.',
        'items' => [
            'website' => [
                'title' => 'Situs pendaftaran sendiri',
                'text' => 'Dengan alamat, logo, dan warna sekolah Anda, dalam bahasa Indonesia, Inggris, dan Arab.',
            ],
            'forms' => [
                'title' => 'Formulir sesuai kebutuhan',
                'text' => 'Atur sendiri isian, berkas, jalur, dan jadwal pendaftaran.',
            ],
            'check' => [
                'title' => 'Pemeriksaan berkas',
                'text' => 'Petugas memeriksa data dan dokumen, lalu memberi tahu orang tua jika ada yang perlu diperbaiki.',
            ],
            'interview' => [
                'title' => 'Tes dan wawancara',
                'text' => 'Bagikan jadwal, catat hasil, dan pindai kartu peserta dengan kode QR.',
            ],
            'announce' => [
                'title' => 'Pengumuman hasil',
                'text' => 'Umumkan hasil seleksi. Orang tua cukup membuka tautan untuk melihatnya.',
            ],
            'safe' => [
                'title' => 'Data terjaga',
                'text' => 'Data tiap sekolah disimpan terpisah. Data pribadi disandikan dan hanya bisa dilihat petugas yang berwenang.',
            ],
        ],
    ],

    'join' => [
        'title' => 'Cara sekolah bergabung',
        'steps' => [
            'contact' => [
                'title' => 'Hubungi kami',
                'text' => 'Ceritakan kebutuhan sekolah Anda lewat email atau telepon.',
            ],
            'setup' => [
                'title' => 'Kami siapkan',
                'text' => 'Kami menyiapkan situs, alamat, dan akun Admin Sekolah untuk Anda.',
            ],
            'adjust' => [
                'title' => 'Atur sesuai sekolah',
                'text' => 'Admin Sekolah mengatur jadwal, formulir, biaya, dan petugas.',
            ],
            'open' => [
                'title' => 'Buka pendaftaran',
                'text' => 'Bagikan alamat situs kepada calon murid dan orang tua.',
            ],
        ],
    ],

    'contact' => [
        'title' => 'Hubungi kami',
        'lead' => 'Ingin memakai layanan ini untuk sekolah Anda? Kami siap membantu.',
        'email' => 'Email',
        'phone' => 'Telepon',
        'none' => 'Detail kontak segera kami tampilkan di sini.',
    ],

    'staff' => [
        'title' => 'Sudah bergabung?',
        'lead' => 'Petugas sekolah masuk lewat situs sekolahnya masing-masing. Pengelola layanan masuk di sini.',
        'signIn' => 'Masuk',
    ],
];
