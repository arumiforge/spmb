<?php

declare(strict_types=1);

/*
 * Backup form (formulir cadangan, R13, D-254): staff enter a registration for a family. Lines used by PHP take
 * `:name`; lines under `ui` are read by the page and take `{name}`. id, en and ar carry the same keys.
 */
return [
    'page' => [
        'title' => 'Tambah pendaftar',
        'list' => 'Data Pendaftar',
        'description' => ':wave · Tahun ajaran :year',
    ],
    'flash' => [
        'saved' => 'Pendaftaran :number tersimpan.',
    ],
    'errors' => [
        'check' => 'Masih ada isian yang perlu dibetulkan. Lihat tanda merah di bawah.',
        'files' => 'Ada berkas yang belum bisa disimpan, jadi pendaftaran belum tersimpan. Lihat tanda merah di bagian Unggah Berkas.',
        'file' => 'Berkas ini tidak bisa dibaca. Coba pilih ulang filenya.',
        'notNeeded' => 'Berkas ini tidak diminta untuk pendaftar ini. Hapus filenya, lalu simpan lagi.',
    ],
    'closed' => [
        'title' => 'Pendaftar belum bisa ditambah',
    ],
    'ui' => [
        'intro' => 'Isi data sesuai keterangan keluarga. Berkas boleh menyusul: unggah nanti di halaman Berkas.',
        'method' => [
            'title' => 'Cara mendaftar',
        ],
        'statements' => [
            'hint' => 'Bacakan pernyataan ini kepada keluarga, lalu centang yang mereka setujui.',
            'chooseClass' => 'Pilih kelas dulu untuk melihat pernyataan yang perlu disetujui keluarga.',
        ],
        'documents' => [
            'title' => 'Unggah Berkas (boleh dilewati)',
            'hint' => 'Unggah berkas yang sudah dibawa keluarga. Yang belum ada boleh menyusul di tab Berkas.',
            'required' => 'Wajib',
            'optional' => 'Tidak wajib',
        ],
        'closed' => [
            'title' => 'Pendaftar belum bisa ditambah',
            'back' => 'Kembali ke Data Pendaftar',
        ],
        'fixErrors' => 'Masih ada isian yang perlu dibetulkan. Lihat tanda merah di bawah.',
        'cancel' => 'Batal',
        'save' => 'Simpan pendaftaran',
        'saving' => 'Menyimpan...',
    ],
];
