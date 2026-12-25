<?php

declare(strict_types=1);

/*
 * Test seats and attendance (R14, R15a, D-059…D-064): the messages of App\Modules\Tes\Seats\SeatService and the
 * reasons written when a registration is cancelled or deleted, or when someone turns up at another session. Lines
 * take `:name`.
 */
return [
    'errors' => [
        'registrationMissing' => 'Data pendaftar tidak ditemukan. Mungkin sudah dihapus.',
        'registrationCancelled' => 'Pendaftaran ini sudah dibatalkan, jadi jadwal dan kehadiran tesnya tidak bisa diubah.',
        'alreadyPlaced' => 'Pendaftar ini sudah punya jadwal tes. Gunakan Pindah Jadwal untuk menggantinya.',
        'notPlaced' => 'Pendaftar ini belum punya jadwal tes.',
        'sameSession' => 'Pendaftar sudah berada di sesi ini. Pilih sesi lain.',
        'notMovable' => 'Pendaftar ini sudah tercatat :status, jadi jadwalnya tidak bisa diubah. Batalkan dulu catatan kehadirannya bila memang salah catat.',
        'hasScores' => 'Peserta ini sudah punya nilai tes, jadi catatan hadirnya tidak bisa dibatalkan. Kosongkan dulu nilainya di Isi Nilai. Nilai yang sudah disetujui perlu dibuka lagi oleh Admin Sekolah.',
        'sessionMissing' => 'Sesi tes tidak ditemukan. Mungkin sudah dihapus.',
        'sessionInactive' => 'Sesi ini sedang tidak menerima peserta baru. Pilih sesi lain atau aktifkan sesi ini dulu.',
        'sessionFull' => 'Sesi ini sudah penuh. Pilih sesi lain, atau centang "Tetap masukkan walau sesi penuh".',
        'otherYear' => 'Sesi ini untuk tahun ajaran lain. Pilih sesi tahun ajaran pendaftar.',
        'otherWave' => 'Sesi ini khusus untuk gelombang lain. Pilih sesi untuk gelombang pendaftar atau sesi untuk semua gelombang.',
        'otherSession' => 'Pendaftar ini sekarang ada di sesi lain. Muat ulang halaman ini lalu coba lagi.',
        'notEnded' => 'Sesi ini belum selesai. Tandai sisanya tidak hadir setelah jam tes berakhir.',
        'holiday' => 'Tanggal sesi ini ditandai hari libur tes. Pilih sesi di hari lain.',
    ],
    'reasons' => [
        'cancelled' => 'Pendaftaran dibatalkan',
        'deleted' => 'Pendaftaran dihapus',
        'arrived' => 'Hadir di sesi lain',
    ],
];
