<?php

declare(strict_types=1);

/**
 * PengaturanSekolah: school identity, branding, languages and time zone pages (D-224, `pengaturan.sekolah`).
 * Field labels come from the settings catalogue; this file holds titles, help and messages. id, en and ar carry the
 * same keys; `{name}` placeholders are filled in the browser, `:name` ones on the server.
 */
return [
    'identity' => [
        'title' => 'Identitas sekolah',
        'description' => 'Nama, alamat, dan kontak sekolah yang tampil di halaman publik, kartu, dan pesan.',
        'sections' => [
            'main' => 'Data sekolah',
            'mainHelp' => 'Nama dan nomor resmi sekolah.',
            'contact' => 'Alamat dan kontak',
            'contactHelp' => 'Dipakai orang tua untuk menghubungi dan menemukan sekolah.',
            'social' => 'Media sosial',
            'socialHelp' => 'Tulis alamat lengkap halaman sekolah, diawali https://. Kosongkan yang tidak dipakai.',
            'motto' => 'Moto',
            'mottoHelp' => 'Tampil di halaman depan. Terjemahan tidak wajib.',
            'parent' => 'Lembaga induk',
            'parentHelp' => 'Yayasan atau lembaga yang menaungi sekolah, jika ada.',
            'mail' => 'Email keluar',
            'mailHelp' => 'Nama pengirim dan alamat balasan untuk email yang dikirim sistem.',
        ],
        'networks' => [
            'instagram' => 'Instagram',
            'facebook' => 'Facebook',
            'youtube' => 'YouTube',
            'tiktok' => 'TikTok',
        ],
        'mapHelp' => 'Salin alamat dari menu Bagikan > Sematkan peta di Google Maps.',
        'socialUnknown' => 'Media sosial ini belum bisa dipakai.',
        'socialInvalid' => 'Tulis alamat lengkap, diawali https://.',
    ],
    'look' => [
        'title' => 'Tampilan',
        'description' => 'Warna, logo, dan foto yang membuat halaman sekolah mudah dikenali.',
        'sections' => [
            'color' => 'Warna sekolah',
            'colorHelp' => 'Dipakai untuk tombol, tautan, dan bagian penting.',
            'logos' => 'Logo dan ikon',
            'logosHelp' => 'Setiap gambar langsung tersimpan setelah diunggah.',
            'hero' => 'Foto sampul',
            'heroHelp' => 'Tampil bergantian di halaman depan. Paling banyak {max} foto.',
        ],
        'accent' => 'Warna gambar hiasan',
        'accents' => [
            'follow' => 'Ikuti warna sekolah',
            'hijau' => 'Hijau',
        ],
        'accentUnknown' => 'Pilihan warna gambar ini belum tersedia.',
        'heroEmpty' => 'Belum ada foto sampul.',
        'heroAdd' => 'Tambah foto',
        'heroCount' => '{count} dari {max} foto',
        'heroAlt' => 'Foto sampul {number}',
    ],
    'images' => [
        'heroFull' => 'Foto sampul sudah :max. Hapus satu foto dulu sebelum menambah.',
    ],
    'locale' => [
        'title' => 'Bahasa dan waktu',
        'description' => 'Bahasa halaman publik dan zona waktu untuk jadwal sekolah.',
        'sections' => [
            'languages' => 'Bahasa halaman publik',
            'languagesHelp' => 'Bahasa Indonesia selalu aktif. Pengunjung bisa memilih bahasa lain yang Anda aktifkan.',
            'timezone' => 'Zona waktu',
            'timezoneHelp' => 'Semua jadwal dan jam di sistem mengikuti zona waktu ini.',
        ],
        'names' => [
            'id' => 'Bahasa Indonesia',
            'en' => 'Bahasa Inggris',
            'ar' => 'Bahasa Arab',
        ],
        'zones' => [
            'Asia/Jakarta' => 'WIB (Waktu Indonesia Barat)',
            'Asia/Makassar' => 'WITA (Waktu Indonesia Tengah)',
            'Asia/Jayapura' => 'WIT (Waktu Indonesia Timur)',
        ],
        'locked' => 'Selalu aktif',
        'notInPlan' => 'Belum termasuk paket sekolah Anda',
    ],
];
