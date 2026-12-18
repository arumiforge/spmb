<?php

declare(strict_types=1);

/**
 * SitusBeranda (R10, D-235): the public home page. The wave cards use SitusJadwal, which the home page shares too.
 * English keys, friendly Indonesian values (spmb-copy); en/ar carry the same keys.
 */
return [
    'title' => 'Beranda',
    'photoAlt' => 'Foto {school}',
    'logoAlt' => 'Logo {school}',
    'notice' => [
        'open' => 'Pendaftaran {wave} sedang dibuka sampai {date}.',
        'upcoming' => 'Pendaftaran {wave} dibuka mulai {date}.',
    ],
    'waves' => [
        'title' => 'Gelombang pendaftaran',
        'intro' => 'Pilih gelombang yang waktunya paling cocok untuk Anda.',
    ],
    'dates' => [
        'title' => 'Tanggal penting',
        'intro' => 'Catat tanggal berikut agar tidak terlewat.',
        'opens' => 'Pendaftaran {wave} dibuka',
        'closes' => 'Pendaftaran {wave} ditutup',
        'announcement' => 'Pengumuman hasil {wave}',
        'reregistration' => 'Daftar ulang {wave} dimulai',
    ],
    'steps' => [
        'title' => 'Cara mendaftar',
        'intro' => 'Ikuti langkah berikut dari awal sampai selesai.',
        'step' => 'Langkah {n}',
        'registration' => ['title' => 'Isi formulir', 'text' => 'Isi data calon murid dan orang tua dengan lengkap.'],
        'documents' => ['title' => 'Unggah berkas', 'text' => 'Kirim foto atau pindaian dokumen yang diminta.'],
        'test' => ['title' => 'Ikuti tes', 'text' => 'Datang ke sekolah sesuai jadwal tes Anda.'],
        'interview' => ['title' => 'Ikuti wawancara', 'text' => 'Calon murid dan orang tua berbincang dengan panitia.'],
        'announcement' => ['title' => 'Lihat pengumuman', 'text' => 'Cek hasil seleksi pada tanggal pengumuman.'],
        'reregistration' => ['title' => 'Daftar ulang', 'text' => 'Selesaikan daftar ulang agar tempat Anda aman.'],
    ],
    'photos' => [
        'title' => 'Suasana sekolah',
    ],
];
