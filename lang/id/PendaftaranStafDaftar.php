<?php

declare(strict_types=1);

/**
 * Data Pendaftar: the staff list of registrations and its export (stage R13, D-250, D-252).
 * Friendly, plain Indonesian; see the spmb-copy skill. The English and Arabic files mirror these keys.
 */
return [
    'title' => 'Data pendaftar',
    'description' => 'Semua calon murid yang sudah mendaftar. Cari, saring, lalu buka datanya.',

    'columns' => [
        'number' => 'Nomor pendaftaran',
        'name' => 'Nama',
        'wave' => 'Gelombang',
        'classType' => 'Kelas',
        'originSchool' => 'Asal sekolah',
        'registeredAt' => 'Waktu daftar',
        'status' => 'Status pendaftaran',
        'documents' => 'Status berkas',
    ],

    'search' => 'Cari nomor pendaftaran, nama, atau NISN',
    'duplicate' => 'Mungkin ganda',
    'duplicateHint' => 'Datanya mirip dengan pendaftar lain. Periksa sebelum diverifikasi.',
    'openLabel' => 'Buka data {0}',
    'noOriginSchool' => 'Belum diisi',

    'filters' => [
        'year' => 'Tahun ajaran',
        'currentYear' => 'Tahun ajaran berjalan',
        'wave' => 'Gelombang',
        'allWaves' => 'Semua gelombang',
        'classType' => 'Kelas',
        'allClasses' => 'Semua kelas',
        'status' => 'Status pendaftaran',
        'allStatuses' => 'Semua status',
        'documents' => 'Status berkas',
        'allDocuments' => 'Semua status berkas',
        'duplicates' => 'Data ganda',
        'allRows' => 'Semua pendaftar',
        'duplicatesOnly' => 'Hanya yang mungkin ganda',
    ],

    'export' => [
        'excel' => 'Unduh Excel',
        'csv' => 'Unduh CSV',
        'hint' => 'File berisi pendaftar sesuai saringan yang sedang dipakai.',
    ],

    'add' => 'Tambah pendaftar',
    'empty' => [
        'title' => 'Belum ada pendaftar',
        'description' => 'Pendaftar akan muncul di sini setelah ada yang mendaftar.',
    ],
];
