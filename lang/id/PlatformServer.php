<?php

declare(strict_types=1);

/**
 * "Kondisi server" (`/kondisi-server` on the central hosts, D-203): read-only server state for Platform Admins.
 * Platform Admin screens are Indonesian only and may use technical terms (CLAUDE.md); en/ar fall back to these lines.
 * Page text uses `{0}` placeholders (filled by useT()).
 */
return [
    'title' => 'Kondisi server',
    'description' => 'Keadaan server saat halaman ini dibuka. Halaman ini hanya membaca, tidak mengubah apa pun.',
    'checkedAt' => 'Diperiksa {0}',
    'unknown' => 'Tidak terbaca',

    'versions' => [
        'title' => 'Versi',
        'php' => 'PHP',
        'laravel' => 'Laravel',
        'postgresql' => 'PostgreSQL',
        'valkey' => 'Valkey',
        'release' => 'Rilis (image)',
        'environment' => 'Lingkungan',
        'noRelease' => 'Belum diisi (SENTRY_RELEASE)',
    ],

    'services' => [
        'title' => 'Layanan',
        'description' => 'Pemeriksaan yang sama dengan /kesehatan, dengan lama tiap pemeriksaan.',
        'colService' => 'Layanan',
        'colStatus' => 'Status',
        'colTime' => 'Lama',
        'milliseconds' => '{0} ms',
        'names' => [
            'central' => 'Database pusat',
            'reference' => 'Database referensi',
            'valkey' => 'Valkey (antrean dan sesi)',
            'valkey_cache' => 'Valkey (cache)',
            'storage' => 'Penyimpanan berkas',
            'ssr' => 'Server SSR (Node)',
            'gotenberg' => 'Gotenberg (PDF)',
        ],
        'status' => [
            'ok' => 'Normal',
            'fail' => 'Gagal',
            'skip' => 'Tidak dipakai',
        ],
    ],

    'queues' => [
        'title' => 'Antrean',
        'horizon' => 'Horizon',
        'colQueue' => 'Antrean',
        'colPending' => 'Menunggu',
        'colFailed' => 'Gagal',
        'open' => 'Buka Horizon',
        'status' => [
            'running' => 'Berjalan',
            'paused' => 'Dijeda',
            'inactive' => 'Tidak berjalan',
            'unknown' => 'Tidak terbaca',
        ],
    ],

    'backups' => [
        'title' => 'Cadangan',
        'pgbackrest' => 'pgBackRest (WAL PostgreSQL)',
        'r2' => 'Penyimpanan cadangan di R2',
        'configured' => 'Sudah diatur',
        'notConfigured' => 'Belum diatur',
        'note' => 'Riwayat cadangan dan uji pemulihan akan tampil di sini mulai tahap S4.',
    ],

    'disk' => [
        'title' => 'Ruang disk',
        'description' => 'Disk tempat folder storage aplikasi.',
        'free' => '{0} kosong dari {1}',
        'used' => '{0}% terpakai',
    ],

    'migrations' => [
        'title' => 'Migrasi database',
        'central' => 'Database pusat',
        'reference' => 'Database referensi',
        'colSchool' => 'Sekolah',
        'colStatus' => 'Status',
        'noSchools' => 'Belum ada sekolah.',
        'pending' => '{0} migrasi belum dijalankan',
        'status' => [
            'ok' => 'Terbaru',
            'behind' => 'Tertinggal',
            'unknown' => 'Tidak terbaca',
        ],
    ],
];
