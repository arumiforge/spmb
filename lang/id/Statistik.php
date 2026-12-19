<?php

declare(strict_types=1);

/**
 * Statistik pendaftar: counts of registrations for staff (stage R16, D-111, D-152, D-262).
 * Friendly, plain Indonesian; see the spmb-copy skill. The English and Arabic files mirror these keys.
 */
return [
    'title' => 'Statistik pendaftar',
    'description' => 'Jumlah pendaftar menurut gelombang, kelas, status, sekolah asal dan tempat tinggal. Tidak ada nama atau data pribadi di halaman ini.',

    'filter' => [
        'label' => 'Pilih data',
        'year' => 'Tahun ajaran',
        'apply' => 'Tampilkan',
        'showing' => 'Menampilkan tahun ajaran {0}.',
    ],

    'tiles' => [
        'label' => 'Ringkasan',
        'total' => 'Semua pendaftar',
        'totalNote' => 'Termasuk yang dibatalkan',
        'active' => 'Masih berjalan',
        'activeNote' => 'Belum dibatalkan',
        'verified' => 'Sudah diverifikasi',
        'cancelled' => 'Dibatalkan',
        'online' => 'Daftar online',
        'onlineNote' => 'Dikirim sendiri oleh keluarga',
    ],

    'privacy' => [
        'title' => 'Menjaga data pribadi',
        'text' => 'Kelompok yang berisi 1 atau 2 anak ditulis "< 3", supaya tidak ada anak yang bisa dikenali dari angkanya.',
    ],

    'sections' => [
        'wave' => [
            'title' => 'Per gelombang',
            'intro' => 'Tidak termasuk pendaftaran yang dibatalkan.',
            'header' => 'Gelombang',
        ],
        'classType' => [
            'title' => 'Per kelas',
            'intro' => 'Tidak termasuk pendaftaran yang dibatalkan.',
            'header' => 'Kelas',
        ],
        'status' => [
            'title' => 'Per status',
            'intro' => 'Semua pendaftaran tahun ini, termasuk yang dibatalkan.',
            'header' => 'Status',
        ],
        'originSchool' => [
            'title' => 'Sekolah asal',
            'intro' => 'Dari sekolah mana calon murid datang. Tidak termasuk pendaftaran yang dibatalkan.',
            'header' => 'Sekolah asal',
        ],
        'region' => [
            'title' => 'Tempat tinggal',
            'intro' => 'Kabupaten atau kota menurut alamat rumah. Tidak termasuk pendaftaran yang dibatalkan.',
            'header' => 'Kabupaten/kota',
        ],
    ],

    'count' => 'Jumlah',
    'otherSchool' => 'Sekolah lain',
    'otherRegion' => 'Wilayah lain',
    'notFilled' => 'Belum diisi',
    'small' => 'kurang dari 3',

    'chart' => [
        'summary' => '{0}. Terbanyak: {1} ({2}).',
        'summaryNone' => '{0}: belum ada data.',
        'top' => 'Grafik menampilkan {0} kelompok terbanyak. Semua kelompok ada di tabel.',
        'showTable' => 'Lihat sebagai tabel',
        'hideTable' => 'Sembunyikan tabel',
    ],

    'download' => 'Unduh CSV',
    'downloadLabel' => 'Unduh tabel {0} sebagai CSV',

    'empty' => [
        'title' => 'Belum ada pendaftar',
        'description' => 'Belum ada pendaftaran di tahun ajaran ini. Pilih tahun ajaran lain, atau kembali lagi nanti.',
    ],
    'noYear' => [
        'title' => 'Belum ada tahun ajaran',
        'description' => 'Tahun ajaran diatur di Pengaturan. Setelah ada pendaftar, jumlahnya muncul di sini.',
    ],
];
