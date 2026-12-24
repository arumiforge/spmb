<?php

declare(strict_types=1);

/**
 * TesPeserta: "Peserta Tes" (R14, D-151), who sits in which test session, for staff with `tes.kehadiran`. Page lines
 * take `{name}`. English keys, friendly Indonesian values (spmb-copy). Staff page only, so Indonesian only.
 */
return [
    'crumb' => 'Tes Penempatan',
    'title' => 'Peserta Tes',
    'description' => 'Pendaftar yang sudah mendapat jadwal tes, lengkap dengan sesi, ruang, dan nomor kursinya.',
    'noYear' => 'Belum ada tahun ajaran yang aktif. Minta admin sekolah mengatur tahun ajaran dulu di Pengaturan.',

    'view' => [
        'label' => 'Pilih daftar',
        'seated' => 'Sudah dapat jadwal',
        'waiting' => 'Belum dapat jadwal',
    ],

    'filter' => [
        'title' => 'Saring daftar',
        'search' => 'Nama atau nomor pendaftaran',
        'session' => 'Sesi',
        'date' => 'Tanggal tes',
        'room' => 'Ruang',
        'wave' => 'Gelombang',
        'classType' => 'Kelas',
        'status' => 'Status tes',
        'all' => 'Semua',
        'apply' => 'Terapkan',
        'reset' => 'Hapus filter',
    ],

    'list' => [
        'seatedTitle' => 'Daftar peserta per sesi',
        'seatedIntro' => 'Urut dari sesi paling awal, lalu nomor kursi.',
        'waitingTitle' => 'Pendaftar yang belum dapat jadwal',
        'waitingIntro' => 'Urut dari gelombang paling awal, lalu yang lebih dulu mendaftar.',
        'seatedTotal' => '{count} peserta',
        'waitingTotal' => '{count} pendaftar',
        'sessionCount' => '{count} peserta',
        'sessionPart' => '{shown} dari {count} peserta ada di halaman ini',
        'seat' => 'Kursi',
        'seatNumber' => 'Kursi {number}',
        'noSeatNumber' => 'Belum ada nomor kursi',
        'name' => 'Nama',
        'classType' => 'Kelas',
        'wave' => 'Gelombang',
        'status' => 'Status tes',
        'actions' => 'Tindakan',
        'auto' => 'Penjadwalan otomatis',
        'eligible' => 'Bisa dijadwalkan',
        'notEligible' => 'Belum memenuhi syarat',
        'openSchedule' => 'Lihat jadwal',
        'openScheduleFor' => 'Lihat jadwal tes {name}',
        'giveSeat' => 'Beri jadwal',
        'giveSeatFor' => 'Beri jadwal tes {name}',
        'toScheduling' => 'Buka Penjadwalan',
        'page' => 'Halaman {page} dari {last}',
        'previous' => 'Sebelumnya',
        'next' => 'Berikutnya',
        'pages' => 'Halaman daftar',
    ],

    'empty' => [
        'seatedTitle' => 'Belum ada peserta tes',
        'seatedBody' => 'Peserta muncul di sini setelah pendaftar mendapat jadwal tes.',
        'waitingTitle' => 'Tidak ada yang menunggu jadwal',
        'waitingBody' => 'Pendaftar baru yang belum dapat jadwal tes akan muncul di sini.',
        'noMatchTitle' => 'Tidak ada yang cocok',
        'noMatchBody' => 'Coba ganti kata pencarian atau hapus filternya.',
    ],
];
