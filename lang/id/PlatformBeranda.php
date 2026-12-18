<?php

declare(strict_types=1);

/**
 * Platform Admin home page (`/` on a central host, D-167): schools per status, provisioning runs, domains with a
 * problem and shortcuts. Central data only. `{0}` placeholders are filled in on the page.
 */
return [
    'title' => 'Beranda',
    'description' => 'Ringkasan sekolah di portal dan hal yang perlu diperhatikan.',
    'welcome' => 'Selamat datang, {0}!',

    'schools' => [
        'title' => 'Sekolah',
        'all' => 'Lihat semua sekolah',
        'status' => [
            'active' => 'Aktif',
            'provisioning' => 'Sedang disiapkan',
            'suspended' => 'Ditangguhkan',
            'archived' => 'Diarsipkan',
        ],
        'filterLabel' => 'Lihat sekolah berstatus {0}',
    ],

    'runs' => [
        'title' => 'Penyiapan sekolah terbaru',
        'description' => 'Lima penyiapan sekolah yang terakhir dimulai.',
        'school' => 'Sekolah',
        'status' => 'Status',
        'time' => 'Waktu',
        'open' => 'Buka {0}',
        'emptyTitle' => 'Belum ada penyiapan sekolah',
        'emptyDescription' => 'Penyiapan muncul di sini setelah Anda menambahkan sekolah baru.',
        'state' => [
            'pending' => 'Menunggu antrean',
            'running' => 'Sedang berjalan',
            'failed' => 'Gagal',
            'done' => 'Selesai',
        ],
    ],

    'domains' => [
        'title' => 'Domain bermasalah',
        'description' => 'Domain yang gagal pada pemeriksaan terakhir. Buka untuk melihat langkah yang gagal.',
        'more' => 'Dan {0} domain lain yang bermasalah.',
        'checked' => 'Diperiksa {0}',
        'notChecked' => 'Belum diperiksa',
        'open' => 'Buka domain {0}',
        'emptyTitle' => 'Semua domain beres',
        'emptyDescription' => 'Tidak ada domain yang gagal pada pemeriksaan terakhir.',
    ],

    'links' => [
        'title' => 'Pintasan',
        'newSchool' => 'Sekolah baru',
        'server' => 'Kondisi server',
    ],
];
