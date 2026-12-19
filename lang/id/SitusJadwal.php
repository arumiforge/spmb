<?php

declare(strict_types=1);

/**
 * SitusJadwal (R10, D-235): the public schedule page and the wave cards (also on the home page, which shares this
 * group). English keys, friendly Indonesian values (spmb-copy); en/ar carry the same keys.
 */
return [
    'title' => 'Jadwal pendaftaran',
    'intro' => 'Lihat kapan pendaftaran dibuka dan ditutup, kapan tes, pengumuman, dan daftar ulang.',
    'year' => 'Tahun ajaran {year}',
    'timesNote' => 'Semua jam memakai waktu {zone}.',
    'empty' => [
        'title' => 'Jadwal belum tersedia',
        'text' => 'Panitia sedang menyiapkan jadwal pendaftaran. Silakan kembali lagi nanti.',
    ],
    'state' => [
        'upcoming' => 'Segera dibuka',
        'open' => 'Sedang dibuka',
        'closed' => 'Pendaftaran ditutup',
        'finished' => 'Selesai',
    ],
    'stage' => [
        'registration' => 'Pendaftaran',
        'test' => 'Tes',
        'announcement' => 'Pengumuman',
        'reregistration' => 'Daftar ulang',
    ],
    'stageState' => [
        'past' => 'Sudah lewat',
        'current' => 'Sedang berlangsung',
        'upcoming' => 'Akan datang',
        'unscheduled' => 'Belum ditentukan',
    ],
    'stagesLabel' => 'Tahapan {wave}',
    'testPending' => 'Jadwal tes akan diumumkan lewat website ini dan nomor WhatsApp yang Anda daftarkan.',
    'notSet' => 'Tanggal belum ditentukan',
    'opens' => 'Dibuka',
    'closes' => 'Ditutup',
    'until' => 'sampai',
    'quota' => 'Kuota',
    'quotaValue' => '{n} murid',
    'actions' => [
        'register' => 'Daftar sekarang',
        'requirements' => 'Lihat persyaratan',
        'schedule' => 'Lihat jadwal lengkap',
    ],
];
