<?php

declare(strict_types=1);

/**
 * SitusSeo (R10, D-149): titles and descriptions of public pages for search engines and link previews, read on the
 * server by App\Modules\Situs\Support\PageSeo (`pages.<key>`, the route name without `situs.`, dots as dashes). The
 * home page uses the settings `site.seo.title` and `site.seo.description` first. `:school` is the school name.
 */
return [
    'pages' => [
        'default' => [
            'title' => '',
            'description' => 'Informasi penerimaan murid baru di :school: persyaratan, jadwal, dan cara mendaftar.',
        ],
        'beranda' => [
            'title' => '',
            'description' => 'Informasi penerimaan murid baru di :school: persyaratan, jadwal, dan cara mendaftar.',
        ],
        'persyaratan' => [
            'title' => 'Persyaratan pendaftaran',
            'description' => 'Syarat dan dokumen yang perlu disiapkan untuk mendaftar di :school.',
        ],
        'jadwal' => [
            'title' => 'Jadwal pendaftaran',
            'description' => 'Tanggal pendaftaran, tes, dan pengumuman penerimaan murid baru di :school.',
        ],
        'tanya-jawab' => [
            'title' => 'Tanya jawab',
            'description' => 'Jawaban atas pertanyaan yang sering diajukan tentang pendaftaran murid baru di :school.',
        ],
        'panduan' => [
            'title' => 'Panduan pendaftaran',
            'description' => 'Langkah mudah mendaftar sebagai murid baru di :school, dari menyiapkan dokumen sampai pengumuman.',
        ],
        'pengumuman-publik' => [
            'title' => 'Pengumuman',
            'description' => 'Kabar terbaru dari panitia penerimaan murid baru :school.',
        ],
        'pendaftaran-formulir' => [
            'title' => 'Formulir pendaftaran',
            'description' => 'Isi formulir pendaftaran murid baru di :school.',
        ],
    ],
    'shareImageAlt' => 'Logo dan nama :school',
];
