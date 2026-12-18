<?php

declare(strict_types=1);

/**
 * Pendaftaran: the public registration form (D-240, D-241). English keys, friendly values (spmb-copy); id, en and
 * ar carry the same keys.
 */
return [
    'title' => 'Pendaftaran Murid Baru',
    'formTitle' => 'Formulir Pendaftaran',
    'finishTitle' => 'Pendaftaran Berhasil',
    'closedTitle' => 'Pendaftaran Belum Dibuka',

    'stages' => [
        'registration' => 'Isi formulir',
        'documents' => 'Berkas',
        'test' => 'Tes',
        'interview' => 'Wawancara',
        'announcement' => 'Pengumuman',
        'reregistration' => 'Daftar ulang',
    ],

    'wave_status' => [
        'not_open' => 'Belum dibuka',
        'open' => 'Sedang dibuka',
        'closed' => 'Sudah ditutup',
        'finished' => 'Sudah selesai',
    ],

    'methods' => [
        'question' => 'Siapa yang mengisi formulir ini?',
        'mandiri' => [
            'label' => 'Saya mengisi sendiri',
            'help' => 'Anda mengisi formulir dan mengunggah berkas sendiri dari rumah.',
        ],
        'dibantu' => [
            'label' => 'Dibantu petugas sekolah',
            'help' => 'Petugas sekolah membantu Anda mengisi formulir. Berkas dibawa saat datang ke sekolah.',
        ],
    ],

    'drafts' => [
        'closed' => 'Maaf, pendaftaran belum dibuka atau sudah ditutup.',
        'class' => 'Pilih kelas yang ingin dituju.',
        'method' => 'Pilih siapa yang mengisi formulir ini.',
        'none' => 'Belum ada formulir yang sedang diisi. Silakan mulai dari awal.',
        'expired' => 'Waktu pengisian sudah habis karena terlalu lama tidak ada kegiatan. Silakan mulai lagi dari awal.',
        'step' => 'Bagian formulir ini tidak ditemukan.',
        'saved' => 'Jawaban sudah disimpan.',
        'check' => 'Ada isian yang perlu diperiksa lagi.',
        'deleted' => 'Formulir sudah dihapus.',
    ],

    'validation' => [
        'rules' => [
            'required' => ':attribute belum diisi.',
            'present' => ':attribute belum diisi.',
            'string' => ':attribute harus berupa tulisan.',
            'max' => [
                'string' => ':attribute terlalu panjang. Paling banyak :max huruf.',
                'numeric' => ':attribute paling besar :max.',
            ],
            'integer' => ':attribute harus berupa angka.',
            'between' => [
                'numeric' => ':attribute harus di antara :min dan :max.',
            ],
            'digits' => ':attribute harus :digits angka.',
            'digits_between' => ':attribute harus berupa angka, paling banyak :max angka.',
            'regex' => 'Penulisan :attribute belum benar.',
            'email' => 'Penulisan :attribute belum benar. Contoh: nama@contoh.com.',
            'date_format' => 'Tanggal :attribute belum benar.',
            'before' => 'Tanggal :attribute harus sebelum hari ini.',
            'after' => 'Tanggal :attribute belum benar.',
            'in' => 'Pilihan :attribute tidak tersedia.',
            'boolean' => 'Pilih Ya atau Tidak untuk :attribute.',
            'enum' => 'Pilihan :attribute tidak tersedia.',
            'array' => 'Isian :attribute belum benar.',
        ],
        'phone' => 'Nomor :attribute belum benar. Tulis nomor HP yang diawali 08, misalnya 081234567890.',
        'region' => 'Pilih :attribute dari daftar yang muncul.',
        'school' => 'Pilih :attribute dari daftar yang muncul, atau tulis namanya sendiri.',
        'statements' => 'Mohon centang semua pernyataan yang wajib.',
        'statements_attribute' => 'pernyataan',
    ],
];
