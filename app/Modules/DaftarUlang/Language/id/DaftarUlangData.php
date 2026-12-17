<?php

/**
 * Data Daftar Ulang (overhaul stage 15, package a3, D-160): the list of children who may re-register, its counts
 * and the Excel download. English keys, friendly Indonesian values (spmb-copy). Status labels come from
 * app/Language/id/Status.php (groups reregistration, administration, interview, payment, equipment).
 */
return [
    'title'       => 'Data Daftar Ulang',
    'breadcrumb'  => 'Daftar Ulang',
    'intro'       => 'Calon murid yang diterima di tahun ajaran {0} dan sudah bisa melihat hasilnya.',
    'noYear'      => 'Belum ada tahun ajaran. Buat tahun ajaran dulu di Pengaturan.',
    'year'        => 'Tahun ajaran',
    'yearCurrent' => '{0} (sekarang)',

    'tableLabel'   => 'Daftar calon murid yang daftar ulang',
    'searchLabel'  => 'Cari nama atau nomor pendaftaran',
    'open'         => 'Buka daftar ulang {0}',
    'lookup'       => 'Cari murid',
    'exportButton' => 'Unduh Excel',

    'counts' => [
        'label'         => 'Ringkasan daftar ulang',
        'total'         => 'Semua',
        'interviewDone' => 'Wawancara selesai',
    ],

    'columns' => [
        'number'         => 'Nomor',
        'name'           => 'Nama',
        'class'          => 'Kelas',
        'wave'           => 'Gelombang',
        'status'         => 'Daftar ulang',
        'administration' => 'Berkas asli',
        'interview'      => 'Wawancara',
        'payment'        => 'Pembayaran',
        'equipment'      => 'Perlengkapan',
        'confirmedAt'    => 'Dikonfirmasi',
        'proofNumber'    => 'Nomor bukti',
    ],

    'filters' => [
        'wave'              => 'Gelombang',
        'allWaves'          => 'Semua gelombang',
        'class'             => 'Kelas',
        'allClasses'        => 'Semua kelas',
        'status'            => 'Status daftar ulang',
        'allStatus'         => 'Semua status daftar ulang',
        'administration'    => 'Status berkas asli',
        'allAdministration' => 'Semua status berkas asli',
        'interview'         => 'Status wawancara',
        'allInterview'      => 'Semua status wawancara',
    ],

    'emptyTitle'  => 'Belum ada calon murid untuk daftar ulang',
    'emptyText'   => 'Calon murid tampil di sini setelah hasil seleksinya diterima dan diumumkan.',
    'noYearTitle' => 'Belum ada tahun ajaran',
    'notYet'      => 'Belum',

    'export' => [
        'file'    => 'data-daftar-ulang',
        'sheet'   => 'Daftar ulang',
        'audit'   => 'Data daftar ulang diunduh',
        'columns' => [
            'number'         => 'Nomor pendaftaran',
            'name'           => 'Nama lengkap',
            'gender'         => 'Jenis kelamin',
            'birthPlace'     => 'Tempat lahir',
            'birthDate'      => 'Tanggal lahir',
            'nisn'           => 'NISN',
            'class'          => 'Kelas diterima',
            'wave'           => 'Gelombang',
            'contactPhone'   => 'Nomor WhatsApp utama',
            'reregistration' => 'Status daftar ulang',
            'administration' => 'Status berkas asli',
            'originals'      => 'Jumlah berkas asli diterima',
            'interview'      => 'Status wawancara',
            'payment'        => 'Status pembayaran',
            'equipment'      => 'Status perlengkapan',
            'confirmedAt'    => 'Waktu konfirmasi',
            'confirmedBy'    => 'Dikonfirmasi oleh',
            'proofNumber'    => 'Nomor bukti daftar ulang',
        ],
    ],
];
