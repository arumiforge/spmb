<?php

declare(strict_types=1);

/**
 * Registration card (D-035, D-247, D-248): the printed card (`pdf.*`, always Indonesian), the reasons the applicant
 * gets no card yet (`reasons.*`, shown on the status page), staff messages and the settings page. id, en and ar
 * carry the same keys.
 */
return [
    'pdf' => [
        'title' => 'Kartu Pendaftaran',
        'heading' => 'Kartu Pendaftaran Murid Baru :year',
        'number' => 'Nomor pendaftaran',
        'name' => 'Nama',
        'birth' => 'Tempat, tanggal lahir',
        'classType' => 'Kelas pilihan',
        'wave' => 'Gelombang',
        'schedule' => 'Jadwal Tes',
        'photo' => 'Tempel pas foto 3 × 4',
        'scan' => 'Pindai untuk memeriksa kartu',
        'cut' => 'gunting di sini',
    ],
    'reasons' => [
        'cancelled' => 'Pendaftaran Anda sudah dibatalkan, jadi kartu tidak bisa diunduh. Hubungi panitia jika ada pertanyaan.',
        'not_checked' => 'Kartu bisa diunduh setelah berkas diperiksa panitia. Silakan cek lagi nanti.',
    ],
    'download' => 'Unduh kartu',
    'downloadHelp' => 'Cetak kartu di kertas A4, lalu gunting di garis putus-putus. Bawa kartu saat tes dan daftar ulang.',
    'staff' => [
        'print' => 'Cetak kartu',
        'renew' => 'Buat kartu baru',
        'renewHelp' => 'Kartu lama tidak berlaku lagi. Pakai ini jika kartu hilang atau dipakai orang lain.',
        'renewed' => 'Kartu baru sudah dibuat. Kartu lama tidak berlaku lagi.',
        'cancelled' => 'Pendaftaran ini sudah dibatalkan, jadi kartunya tidak bisa dicetak.',
    ],
    'settings' => [
        'title' => 'Kartu dan halaman status',
        'description' => 'Atur kapan calon murid bisa mengunduh kartu, catatan di kartu, dan apa saja yang bisa dilakukan di halaman status.',
        'cardSection' => 'Kartu pendaftaran',
        'statusSection' => 'Halaman status',
        'when' => [
            'immediately' => 'Langsung setelah mendaftar',
            'after_check' => 'Setelah berkas diperiksa panitia',
        ],
    ],
];
