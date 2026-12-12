<?php

/**
 * Texts of the React public pages of the Situs module (overhaul stage 7): home page, /persyaratan, /jadwal and
 * /tanya-jawab. Kept apart from Situs.php (mostly staff text) so public pages carry only what they show.
 * Friendly Indonesian (spmb-copy, bahasa-indonesia-plain); English and Arabic in ../en and ../ar (D-109).
 */
return [
    'common' => [
        'register'        => 'Daftar Sekarang',
        'checkStatus'     => 'Cek Status',
        'seeRequirements' => 'Lihat Persyaratan',
        'seeSchedule'     => 'Lihat Jadwal',
        'readGuide'       => 'Baca Panduan',
        'academicYear'    => 'Tahun Ajaran {0}',
        'opensNewTab'     => '(membuka tab baru)',
    ],

    'home' => [
        'description'  => 'Pendaftaran murid baru {0}: persyaratan, jadwal gelombang, cara mendaftar online, dan kontak panitia.',
        'introOpen'    => 'Pendaftaran murid baru sedang dibuka. Daftar online dari HP atau komputer, tanpa perlu datang ke sekolah.',
        'introOffline' => 'Pendaftaran sedang berlangsung di sekolah. Silakan datang langsung untuk dibantu panitia.',
        'introClosed'  => 'Pendaftaran murid baru belum dibuka. Sambil menunggu, baca persyaratan dan jadwal agar Bapak/Ibu siap saat pendaftaran dibuka.',
        'introGuide'   => 'Baca panduan pendaftaran untuk mengetahui langkah-langkahnya.',
        'slidesLabel'  => 'Foto sekolah',
        'slidesPause'  => 'Hentikan pergantian foto',
        'slidesPlay'   => 'Putar pergantian foto',
        'slideShow'    => 'Tampilkan foto {0}',

        'stepsTitle' => 'Cara mendaftar',
        'stepsIntro' => 'Empat langkah saja. Sebagian besar bisa dilakukan dari HP.',
        'step'       => 'Langkah {0}',
        'steps'      => [
            ['title' => 'Siapkan data dan berkas', 'text' => 'Baca persyaratan dan siapkan berkas yang diminta. Berkas tertentu diunggah langsung di formulir.'],
            ['title' => 'Isi formulir', 'text' => 'Isi data calon murid, sekolah asal, dan orang tua atau wali. Unggah berkas di langkah terakhir.'],
            ['title' => 'Simpan nomor dan kartu', 'text' => 'Simpan nomor pendaftaran dan tautan pribadi. Unduh kartu di halaman Cek Status.'],
            ['title' => 'Ikuti tes dan pengumuman', 'text' => 'Datang tes sesuai jadwal, lalu lihat hasilnya di Cek Status.'],
        ],

        'wavesTitle' => 'Gelombang pendaftaran',
        'wavesIntro' => 'Daftar di gelombang yang sedang dibuka. Setiap gelombang punya tanggal tes dan pengumuman sendiri.',
        'wavesAll'   => 'Lihat jadwal lengkap',

        'requirementsTitle' => 'Persyaratan',
        'requirementsIntro' => 'Berkas yang diunggah saat mengisi formulir dan dokumen asli yang dibawa ke sekolah.',
        'requirementsMore'  => '+{0} berkas lainnya',
        'requirementsAll'   => 'Lihat semua persyaratan',

        'faqTitle' => 'Pertanyaan yang sering diajukan',
        'faqIntro' => 'Jawaban singkat untuk pertanyaan orang tua.',
        'faqAll'   => 'Lihat semua tanya jawab',

        'contactTitle' => 'Lokasi dan kontak',
        'contactIntro' => 'Datang langsung, telepon, atau kirim pesan. Panitia siap membantu.',
        'address'      => 'Alamat',
        'phone'        => 'Telepon',
        'whatsapp'     => 'WhatsApp panitia',
        'email'        => 'Email',
        'directions'   => 'Buka petunjuk arah',
    ],

    'waves' => [
        'status' => [
            'belum_dibuka' => 'Akan dibuka',
            'aktif'        => 'Sedang dibuka',
            'ditutup'      => 'Sudah ditutup',
            'selesai'      => 'Selesai',
        ],
        'opens'          => 'Dibuka',
        'closes'         => 'Ditutup',
        'quota'          => 'Kuota',
        'quotaValue'     => '{0} murid',
        'test'           => 'Tes pemetaan',
        'testPending'    => 'Akan diinformasikan melalui website resmi SPMB dan WhatsApp yang terdaftar',
        'announcement'   => 'Pengumuman hasil',
        'reregistration' => 'Daftar ulang',
        'notYet'         => 'Akan diinformasikan',
        'range'          => '{0} – {1}',
        'emptyTitle'     => 'Jadwal belum diumumkan',
        'emptyText'      => 'Panitia sedang menyiapkan jadwal pendaftaran. Silakan cek lagi nanti.',
    ],

    'documents' => [
        'required'          => 'Wajib',
        'optional'          => 'Tidak wajib',
        'mayFollow'         => 'Boleh menyusul',
        'upload'            => 'Diunggah di formulir',
        'uploadLater'       => 'Diunggah di Cek Status',
        'paper'             => 'Dokumen asli',
        'dueRegistration'   => 'Dibawa saat pendaftaran',
        'dueReregistration' => 'Dibawa saat daftar ulang',
        'dueNone'           => 'Tidak perlu dibawa',
        'fileRule'          => 'Format {0}, paling besar {1}',
    ],

    'persyaratan' => [
        'title'        => 'Persyaratan Pendaftaran',
        'description'  => 'Berkas dan dokumen yang perlu disiapkan untuk mendaftar di {0}, serta langkah-langkah pendaftarannya.',
        'intro'        => 'Siapkan berkas berikut sebelum mendaftar agar pendaftaran berjalan lancar.',
        'uploadsTitle' => 'Berkas yang diunggah',
        'uploadsIntro' => 'Foto atau pindai berkas dengan jelas. Semua tulisan harus terbaca.',
        'paperTitle'   => 'Dokumen asli yang dibawa',
        'paperIntro'   => 'Dokumen ini tidak perlu diunggah. Bawa aslinya ke sekolah, panitia akan memeriksanya.',
        'emptyTitle'   => 'Daftar berkas belum diumumkan',
        'emptyText'    => 'Panitia sedang menyiapkan daftar berkas. Silakan cek lagi nanti atau hubungi panitia.',
        'stepsTitle'   => 'Langkah pendaftaran',
        'steps'        => [
            'prepare'       => 'Siapkan berkas yang diminta di atas.',
            'prepareNoDocs' => 'Siapkan data diri calon murid dan data orang tua atau wali.',
            'form'          => 'Isi formulir pendaftaran online, atau datang langsung ke sekolah untuk dibantu panitia.',
            'number'        => 'Simpan nomor pendaftaran dan tautan pribadi yang muncul setelah mendaftar.',
            'upload'        => 'Pantau pemeriksaan berkas di halaman Cek Status. Unggah ulang jika panitia memintanya.',
            'card'          => 'Unduh dan cetak kartu pendaftaran.',
            'test'          => 'Ikuti tes sesuai jadwal yang diumumkan panitia.',
        ],
    ],

    'jadwal' => [
        'title'       => 'Jadwal Pendaftaran',
        'description' => 'Jadwal gelombang pendaftaran murid baru {0}: tanggal buka dan tutup, tes pemetaan, pengumuman, dan daftar ulang.',
        'intro'       => 'Pendaftaran dibagi menjadi beberapa gelombang. Daftar di gelombang yang sedang dibuka.',
        'timesNote'   => 'Semua waktu dalam WIB.',
    ],

    'tanyaJawab' => [
        'title'       => 'Tanya Jawab',
        'description' => 'Jawaban atas pertanyaan yang sering diajukan orang tua tentang pendaftaran murid baru di {0}.',
        'intro'       => 'Jawaban atas pertanyaan yang sering diajukan orang tua dan calon murid. Pilih pertanyaan untuk membaca jawabannya.',
        'topics'      => 'Topik',
        'searchLabel' => 'Cari pertanyaan',
        'searchHint'  => 'Ketik kata, misalnya "biaya" atau "seragam"',
        'searchFound' => '{0} pertanyaan cocok.',
        'searchNone'  => 'Belum ada pertanyaan yang cocok. Coba kata lain, atau tanyakan langsung lewat kontak di bawah.',
        'searchClear' => 'Hapus pencarian',
        'emptyTitle'  => 'Belum ada tanya jawab',
        'emptyText'   => 'Panitia sedang menyiapkan jawaban. Sementara itu, baca persyaratan dan jadwal pendaftaran.',
        'moreTitle'   => 'Pertanyaan Anda belum terjawab?',
        'moreText'    => 'Hubungi panitia pendaftaran. Kami senang membantu.',
        'noContact'   => 'Kontak panitia belum diisi. Silakan datang langsung ke sekolah.',
    ],
];
