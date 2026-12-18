<?php

declare(strict_types=1);

/**
 * Platform Admin page of the shared reference database (`/referensi` on the central hosts). Platform Admin screens
 * are Indonesian only and may use technical terms (CLAUDE.md); en/ar fall back to these lines.
 */
return [
    'title' => 'Data referensi',
    'crumb' => 'Data referensi',
    'intro' => 'Data wilayah dan daftar SD/MI nasional yang dipakai semua sekolah. Halaman ini hanya untuk dilihat.',

    'versions' => [
        'title' => 'Versi data',
        'description' => 'Daftar yang sedang terpasang di database referensi.',
        'imported' => 'Diimpor {0}',
        'notImported' => 'Tanggal impor tidak tercatat',
        'empty' => 'Belum ada data yang diimpor.',
        'datasets' => [
            'wilayah' => 'Wilayah (provinsi sampai desa)',
            'sekolah-sd-mi' => 'Sekolah SD/MI',
        ],
    ],

    'regions' => [
        'title' => 'Jumlah wilayah',
        'description' => 'Per tingkat wilayah.',
    ],
    'schools' => [
        'title' => 'Jumlah sekolah',
        'description' => 'Per jenjang, termasuk yang sudah nonaktif.',
        'inactive' => 'Nonaktif',
        'empty' => 'Belum ada sekolah.',
    ],
    'cached' => 'Angka disimpan sementara selama 10 menit dan langsung diperbarui setelah impor.',

    'search' => [
        'title' => 'Cari wilayah atau sekolah',
        'label' => 'Kata kunci',
        'placeholder' => 'Nama wilayah, nama sekolah, atau NPSN',
        'submit' => 'Cari',
        'minLength' => 'Ketik minimal {0} huruf.',
        'regions' => 'Wilayah',
        'schools' => 'Sekolah',
        'noRegions' => 'Tidak ada wilayah yang cocok.',
        'noSchools' => 'Tidak ada sekolah yang cocok.',
        'emptyTitle' => 'Tidak ditemukan',
        'emptyDescription' => 'Coba kata kunci lain, misalnya sebagian nama desa atau NPSN 8 angka.',
        'code' => 'Kode {0}',
        'npsn' => 'NPSN {0}',
        'noNpsn' => 'Tanpa NPSN',
        'inactive' => 'Nonaktif',
    ],

    'update' => [
        'title' => 'Cara memperbarui data',
        'description' => 'Data referensi tidak bisa diubah dari halaman ini.',
        'step1' => 'Taruh berkas daftar terbaru di folder database/reference (ikut image aplikasi).',
        'step2' => 'Jalankan perintah ini di container aplikasi pada server:',
        'step3' => 'Perintah ini mengisi ulang database referensi dan mencatat versi barunya. Data sekolah asal milik masing-masing sekolah tidak ikut berubah.',
    ],
];
