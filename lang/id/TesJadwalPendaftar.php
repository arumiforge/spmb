<?php

declare(strict_types=1);

/**
 * TesJadwalPendaftar: the test seat of one applicant (R14, D-059, D-060, D-061, D-064, D-151), for staff with
 * `tes.kehadiran`. Server lines use `:name`, page lines (`ui`) `{name}`. English keys, friendly Indonesian values
 * (spmb-copy). Staff page only, so Indonesian only.
 */
return [
    'title' => 'Jadwal Tes',
    'description' => 'Beri, pindahkan, atau hapus jadwal tes satu pendaftar.',
    'crumb' => 'Tes Penempatan',

    'done' => [
        'assigned' => ':name sudah dijadwalkan pada :session.',
        'moved' => 'Jadwal tes :name dipindah ke :session.',
        'removed' => ':name sudah dikeluarkan dari jadwal tes.',
    ],

    'errors' => [
        'sessionRequired' => 'Pilih sesi tes dulu.',
        'full' => 'Sesi ini sudah penuh. Pilih sesi lain.',
        'past' => 'Tanggal sesi ini sudah lewat. Pilih sesi lain.',
        'pastFirstSeat' => 'Tanggal sesi ini sudah lewat. Pilih sesi mulai hari ini.',
        'earlier' => 'Tanggal sesi ini lebih awal dari jadwal sekarang. Pilih tanggal yang sama atau sesudahnya, atau minta Admin Sekolah memindahkannya.',
        'reasonRequired' => 'Tulis alasannya, minimal :min huruf.',
        'reasonShort' => 'Alasan terlalu pendek. Tulis minimal :min huruf.',
        'reasonLong' => 'Alasan terlalu panjang. Tulis paling banyak :max huruf.',
    ],

    'ui' => [
        'applicant' => [
            'title' => 'Pendaftar',
            'name' => 'Nama',
            'number' => 'Nomor pendaftaran',
            'class' => 'Kelas',
            'wave' => 'Gelombang',
            'open' => 'Lihat data pendaftar',
        ],
        'seat' => [
            'title' => 'Jadwal sekarang',
            'date' => 'Hari dan tanggal',
            'time' => 'Jam',
            'session' => 'Sesi',
            'room' => 'Ruang',
            'location' => 'Lokasi',
            'number' => 'Nomor kursi',
            'status' => 'Kehadiran',
            'emptyTitle' => 'Belum punya jadwal tes',
            'emptyBody' => 'Beri jadwal agar pendaftar tahu kapan dan di mana harus ikut tes.',
            'emptyClosed' => 'Pendaftar ini tidak punya jadwal tes.',
        ],
        'notes' => [
            'cancelled' => 'Pendaftaran ini sudah dibatalkan, jadi jadwal tesnya tidak bisa diubah.',
            'recorded' => 'Pendaftar ini sudah tercatat {status}, jadi jadwalnya tidak bisa dipindah atau dihapus. Kalau salah catat, batalkan dulu catatan kehadirannya.',
            'past' => 'Tanggal tes ini sudah lewat dan pendaftar belum tercatat hadir. Pindahkan ke sesi lain kalau tesnya susulan.',
        ],
        'actions' => [
            'assign' => 'Beri jadwal tes',
            'assignSubmit' => 'Simpan Jadwal',
            'move' => 'Pindah jadwal',
            'moveSubmit' => 'Pindahkan',
            'remove' => 'Keluarkan dari jadwal',
            'removeSubmit' => 'Keluarkan',
            'cancel' => 'Batal',
        ],
        'dialog' => [
            'assignBody' => 'Pilih sesi tes untuk {name}.',
            'moveBody' => 'Pilih sesi baru untuk {name}. Jadwal sekarang: {current}.',
            'removeTitle' => 'Keluarkan dari jadwal tes?',
            'removeBody' => '{name} tidak punya jadwal tes lagi dan kursinya bisa dipakai pendaftar lain. Jadwal baru bisa diberikan kapan saja.',
        ],
        'picker' => [
            'label' => 'Sesi tes',
            'search' => 'Cari sesi',
            'placeholder' => 'Ketik tanggal, sesi, atau ruang',
            'free' => 'Sisa {free} dari {quota} kursi',
            'full' => 'Penuh ({quota} kursi)',
            'past' => 'Sudah lewat',
            'none' => 'Tidak ada sesi yang cocok. Coba kata lain.',
            'count' => '{count} sesi ditemukan',
            'empty' => 'Belum ada sesi yang bisa dipilih untuk pendaftar ini.',
            'emptyManage' => 'Buat sesi baru atau aktifkan sesi yang ada di halaman Sesi Tes.',
            'emptyAsk' => 'Minta Admin Sekolah menyiapkan sesinya.',
            'sessions' => 'Buka Sesi Tes',
        ],
        'allowFull' => 'Tetap masukkan walau sesi penuh',
        'allowFullHint' => 'Pastikan ruangnya masih cukup untuk satu peserta lagi.',
        'reason' => [
            'label' => 'Alasan',
            'optional' => 'Alasan (boleh dikosongkan)',
            'placeholder' => 'Contoh: sakit, minta tes susulan',
            'hint' => 'Minimal {min} huruf. Alasan ini tersimpan di riwayat.',
        ],
        'history' => [
            'title' => 'Riwayat jadwal',
            'from' => 'Dari: {session}',
            'to' => 'Ke: {session}',
            'session' => 'Sesi: {session}',
            'reason' => 'Alasan: {reason}',
            'by' => 'Oleh {name}, {at}',
            'system' => 'sistem',
            'emptyTitle' => 'Belum ada riwayat',
            'emptyBody' => 'Setiap perubahan jadwal akan tercatat di sini.',
        ],
        'links' => [
            'participants' => 'Peserta Tes',
            'changes' => 'Riwayat Jadwal',
        ],
    ],
];
