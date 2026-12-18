<?php

declare(strict_types=1);

/**
 * PengaturanChecklist: the setup checklist on the school dashboard (D-203, D-227). Item texts are read on the server
 * (`items.<key>.label|hint`); the card texts in the browser, where `{name}` placeholders are filled. id, en and ar
 * carry the same keys.
 */
return [
    'title' => 'Persiapan sekolah',
    'intro' => 'Lengkapi langkah berikut agar sekolah siap menerima pendaftaran.',
    'progress' => '{done} dari {total} selesai',
    'progressLabel' => 'Kemajuan persiapan sekolah',
    'action' => 'Atur sekarang',
    'doneBadge' => 'Selesai',
    'soon' => 'Halamannya segera tersedia',
    'readyTitle' => 'Sekolah siap menerima pendaftaran',
    'readyText' => 'Semua langkah persiapan sudah selesai. Anda tetap bisa mengubahnya kapan saja lewat menu Pengaturan.',
    'hide' => 'Sembunyikan',

    'items' => [
        'identity' => [
            'label' => 'Lengkapi identitas sekolah',
            'hint' => 'Isi alamat sekolah dan nomor telepon, WhatsApp, atau email yang bisa dihubungi.',
        ],
        'logo' => [
            'label' => 'Unggah logo sekolah',
            'hint' => 'Logo tampil di halaman pendaftaran dan dokumen sekolah.',
        ],
        'academic_year' => [
            'label' => 'Pilih tahun ajaran',
            'hint' => 'Tentukan tahun ajaran untuk pendaftaran tahun ini.',
        ],
        'classes' => [
            'label' => 'Tambahkan kelas',
            'hint' => 'Sediakan paling sedikit satu kelas yang bisa dipilih calon murid.',
        ],
        'wave' => [
            'label' => 'Siapkan gelombang pendaftaran',
            'hint' => 'Buat gelombang yang sedang dibuka atau akan dibuka pada tahun ajaran ini.',
        ],
        'documents' => [
            'label' => 'Tentukan berkas pendaftaran',
            'hint' => 'Pilih berkas yang perlu diunggah calon murid.',
        ],
        'form' => [
            'label' => 'Terbitkan formulir pendaftaran',
            'hint' => 'Periksa formulir, lalu terbitkan agar bisa diisi calon murid.',
        ],
        'team' => [
            'label' => 'Tambahkan anggota tim',
            'hint' => 'Buat akun untuk panitia lain agar pekerjaan bisa dibagi.',
        ],
    ],
];
