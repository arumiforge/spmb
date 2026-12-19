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
        'classFull' => 'Maaf, kelas ini sudah penuh. Silakan pilih kelas lain.',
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

    // Public form page (R11, Pendaftaran/Formulir): frontend texts, `{name}` placeholders.
    'page' => [
        'optional' => '(boleh dikosongkan)',
        'pick' => 'Pilih…',
        'yes' => 'Ya',
        'no' => 'Tidak',
        'loading' => 'Memuat…',
        'loadFailed' => 'Daftar belum bisa dimuat. Periksa internet Anda, lalu coba lagi.',
        'searchPlaceholder' => 'Ketik minimal 3 huruf untuk mencari',
        'noResults' => 'Tidak ditemukan. Anda boleh menulis namanya sendiri.',
        'region' => [
            'parentFirst' => 'Pilih {parent} dulu',
        ],
        'school' => [
            'hint' => 'Cari sekolah asal di daftar. Kalau tidak ada, tulis saja namanya.',
            'picked' => 'Sekolah dipilih dari daftar (NPSN {npsn}).',
            'pickedNoNpsn' => 'Sekolah dipilih dari daftar.',
        ],
        'choose' => [
            'title' => 'Pilih kelas',
            'lead' => 'Pilih kelas yang ingin dituju. Setelah itu Anda mengisi formulir langkah demi langkah.',
            'academicYear' => 'Tahun ajaran {year}',
            'waves' => 'Gelombang pendaftaran',
            'waveDates' => '{from} sampai {until}',
            'classes' => 'Kelas yang dibuka',
            'noClasses' => 'Belum ada kelas yang dibuka.',
            'stages' => 'Tahap pendaftaran',
            'start' => 'Mulai mengisi',
            'starting' => 'Menyiapkan formulir…',
            'classMissing' => 'Pilih salah satu kelas dulu.',
            'full' => 'Penuh',
            'methodMissing' => 'Pilih salah satu cara mengisi dulu.',
        ],
        'closed' => [
            'title' => 'Pendaftaran sedang tutup',
            'help' => 'Silakan kembali lagi saat pendaftaran dibuka, atau hubungi sekolah kalau ada pertanyaan.',
        ],
        'stepsLabel' => 'Langkah pengisian',
        'next' => 'Simpan dan lanjut',
        'back' => 'Kembali',
        'saving' => 'Menyimpan…',
        'autosave' => [
            'saving' => 'Menyimpan…',
            'saved' => 'Tersimpan',
            'unsaved' => 'Belum tersimpan',
        ],
        'errorSummary' => 'Ada isian yang perlu diperbaiki.',
        'fixStep' => 'Perbaiki langkah {step}',
        'network' => 'Data belum terkirim. Periksa internet Anda, lalu coba lagi.',
        'documents' => [
            'required' => 'Wajib',
            'optional' => 'Tidak wajib',
            'mayFollow' => 'Wajib, boleh menyusul',
            'bringToSchool' => 'Tidak perlu diunggah. Bawa berkas ini ke sekolah.',
            'pick' => 'Pilih atau seret berkas ke sini',
            'uploading' => 'Mengunggah…',
            'view' => 'Lihat',
            'remove' => 'Hapus',
            'removeTitle' => 'Hapus berkas {name}?',
            'removeHelp' => 'Berkas ini akan dihapus. Anda bisa mengunggah yang baru.',
            'failed' => 'Berkas belum terunggah. Coba lagi.',
            'tooBig' => 'Ukuran berkas terlalu besar. Paling besar {size} MB.',
            'example' => 'Unduh contoh',
        ],
        'statements' => [
            'intro' => 'Baca lalu centang setiap pernyataan di bawah ini.',
            'cleared' => 'Ada isian yang berubah. Mohon centang lagi pernyataannya.',
            'allNeeded' => 'Centang semua pernyataan untuk bisa mengirim.',
            'confirm' => 'Saya menyatakan bahwa data yang saya isi sudah benar.',
        ],
        'summary' => [
            'edit' => 'Ubah',
            'editStep' => 'Ubah {step}',
            'empty' => 'Belum diisi',
            'noFile' => 'Belum diunggah',
        ],
        'send' => 'Kirim pendaftaran',
        'sending' => 'Mengirim…',
        'expired' => [
            'title' => 'Waktu pengisian sudah habis',
            'help' => 'Isian disimpan paling lama {minutes} menit tanpa kegiatan. Silakan mulai lagi dari awal.',
            'restart' => 'Mulai lagi',
        ],
        'sessionNote' => 'Isian tersimpan otomatis di perangkat ini selama {minutes} menit sejak terakhir diubah.',
    ],
];
