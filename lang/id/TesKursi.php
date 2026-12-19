<?php

declare(strict_types=1);

/*
 * Test seats (R14, D-059…D-064): the messages of App\Modules\Tes\Seats\SeatService and the reasons it writes when a
 * registration is cancelled or deleted. Lines take `:name`.
 */
return [
    'errors' => [
        'registrationMissing' => 'Data pendaftar tidak ditemukan. Mungkin sudah dihapus.',
        'registrationCancelled' => 'Pendaftaran ini sudah dibatalkan, jadi jadwal tesnya tidak bisa diubah.',
        'alreadyPlaced' => 'Pendaftar ini sudah punya jadwal tes. Gunakan Pindah Jadwal untuk menggantinya.',
        'notPlaced' => 'Pendaftar ini belum punya jadwal tes.',
        'sameSession' => 'Pendaftar sudah berada di sesi ini. Pilih sesi lain.',
        'notMovable' => 'Pendaftar ini sudah tercatat :status, jadi jadwalnya tidak bisa diubah. Batalkan dulu catatan kehadirannya bila memang salah catat.',
        'sessionMissing' => 'Sesi tes tidak ditemukan. Mungkin sudah dihapus.',
        'sessionInactive' => 'Sesi ini sedang tidak menerima peserta baru. Pilih sesi lain atau aktifkan sesi ini dulu.',
        'sessionFull' => 'Sesi ini sudah penuh. Pilih sesi lain, atau centang "Tetap masukkan walau sesi penuh".',
        'otherYear' => 'Sesi ini untuk tahun ajaran lain. Pilih sesi tahun ajaran pendaftar.',
        'otherWave' => 'Sesi ini khusus untuk gelombang lain. Pilih sesi untuk gelombang pendaftar atau sesi untuk semua gelombang.',
        'holiday' => 'Tanggal sesi ini ditandai hari libur tes. Pilih sesi di hari lain.',
    ],
    'reasons' => [
        'cancelled' => 'Pendaftaran dibatalkan',
        'deleted' => 'Pendaftaran dihapus',
    ],
];
