<?php

declare(strict_types=1);

/**
 * Staff guides in the dashboard (`/admin/panduan`, D-097, D-263). Staff pages are Indonesian only. Server text uses
 * `:name` placeholders; page text uses `{0}` (filled by useT()). Friendly, plain Indonesian; see the spmb-copy skill.
 */
return [
    'title' => 'Panduan',
    'description' => 'Langkah-langkah memakai SPMB sesuai tugas Anda.',
    'roleTitle' => 'Panduan :role',
    'introTitle' => 'Pengantar',

    // Panduan/Index
    'ownTitle' => 'Panduan Anda',
    'ownIntro' => 'Buka panduan sesuai peran akun Anda.',
    'ownEmpty' => 'Akun Anda belum punya peran, jadi belum ada panduan. Minta Admin Sekolah mengatur peran akun Anda.',
    'othersTitle' => 'Panduan peran lain',
    'othersIntro' => 'Sebagai Super Admin, Anda bisa membaca panduan semua peran.',
    'locked' => 'Anda hanya bisa membuka panduan untuk peran akun Anda sendiri.',
    'open' => 'Buka panduan',
    'searchAll' => 'Cari di semua panduan Anda',
    'searchAllHint' => 'Tulis satu kata atau lebih, misalnya "kata sandi".',
    'searching' => 'Mencari…',
    'resultsFound' => '{0} bagian cocok.',
    'resultsNone' => 'Belum ada bagian yang cocok. Coba kata lain.',
    'resultIn' => 'Di {0}',

    // Panduan/Peran
    'searchPage' => 'Cari di panduan ini',
    'searchPageHint' => 'Bagian yang tidak cocok disembunyikan sementara.',
    'pageFound' => '{0} bagian cocok.',
    'pageNone' => 'Belum ada bagian yang cocok. Coba kata lain.',
    'clear' => 'Hapus pencarian',
    'contents' => 'Daftar isi',
    'intro' => 'Pengantar',
    'empty' => 'Panduan ini belum berisi apa pun.',
    'back' => 'Kembali ke daftar panduan',
];
