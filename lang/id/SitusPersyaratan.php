<?php

declare(strict_types=1);

/**
 * Public page "Persyaratan" (Situs, D-235): classes, statements, documents and the registration steps. Friendly
 * Indonesian for parents and applicants (spmb-copy); en/ar carry the same keys and fall back to Indonesian.
 */
return [
    'title' => 'Persyaratan pendaftaran',
    'lead' => 'Siapkan hal-hal berikut sebelum mendaftar. Semua bisa disiapkan dari rumah.',
    'classes' => [
        'title' => 'Kelas yang dibuka',
        'lead' => 'Pilih satu kelas saat mengisi formulir.',
        'empty' => 'Daftar kelas belum diumumkan. Silakan kembali lagi nanti.',
    ],
    'statements' => [
        'title' => 'Pernyataan yang disetujui',
        'lead' => 'Saat mendaftar, Anda akan diminta menyetujui pernyataan berikut.',
        'forClass' => 'Khusus kelas {class}',
        'required' => 'Wajib',
        'optional' => 'Pilihan',
    ],
    'documents' => [
        'title' => 'Berkas yang disiapkan',
        'lead' => 'Berkas bertanda "Wajib" harus ada. Berkas lain diserahkan bila Anda memilikinya.',
        'upload' => [
            'title' => 'Diunggah saat mendaftar',
            'text' => 'Foto atau pindai berkas ini, lalu unggah di formulir.',
        ],
        'paper' => [
            'title' => 'Dibawa ke sekolah',
            'text' => 'Bawa berkas ini dalam bentuk kertas saat datang ke sekolah.',
        ],
        'required' => 'Wajib',
        'optional' => 'Bila ada',
        'reregistration' => 'Saat daftar ulang',
        'formats' => 'Jenis berkas {formats}, paling besar {size}',
        'example' => 'Lihat contoh',
        'empty' => 'Daftar berkas belum diumumkan. Silakan kembali lagi nanti.',
    ],
    'steps' => [
        'title' => 'Langkah pendaftaran',
        'lead' => 'Inilah urutan yang akan Anda lalui.',
        'registration' => [
            'title' => 'Isi formulir',
            'text' => 'Isi data calon murid secara daring, lalu simpan nomor pendaftaran Anda.',
        ],
        'documents' => [
            'title' => 'Pemeriksaan berkas',
            'text' => 'Panitia memeriksa berkas Anda. Bila ada yang perlu diperbaiki, Anda akan diberi tahu.',
        ],
        'test' => [
            'title' => 'Tes',
            'text' => 'Calon murid mengikuti tes di sekolah sesuai jadwal.',
        ],
        'interview' => [
            'title' => 'Wawancara',
            'text' => 'Calon murid berbincang dengan panitia agar saling mengenal.',
        ],
        'announcement' => [
            'title' => 'Pengumuman',
            'text' => 'Sekolah mengumumkan hasil pendaftaran. Anda bisa melihatnya dengan nomor pendaftaran.',
        ],
        'reregistration' => [
            'title' => 'Daftar ulang',
            'text' => 'Calon murid yang diterima memastikan tempatnya di sekolah.',
        ],
    ],
    'actions' => [
        'title' => 'Sudah siap?',
        'text' => 'Bila semua sudah disiapkan, Anda bisa mulai mendaftar.',
        'schedule' => 'Lihat jadwal',
        'qna' => 'Baca tanya jawab',
    ],
    'size' => [
        'kb' => '{size} KB',
        'mb' => '{size} MB',
    ],
];
