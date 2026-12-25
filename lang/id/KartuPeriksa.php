<?php

declare(strict_types=1);

/**
 * The public card check page (`/kartu/{token}`, D-247). id, en and ar carry the same keys; `{0}` is the school name.
 */
return [
    'title' => 'Pemeriksaan Kartu',
    'validTitle' => 'Kartu sah',
    'validText' => 'Kartu ini terdaftar di sistem pendaftaran {0}.',
    'cancelledTitle' => 'Pendaftaran dibatalkan',
    'cancelledText' => 'Pendaftaran calon murid ini sudah dibatalkan. Hubungi panitia jika ada pertanyaan.',
    'invalidTitle' => 'Kartu tidak berlaku',
    'invalidText' => 'Kartu ini sudah diganti dengan kartu baru atau tidak dikenal. Mintalah calon murid menunjukkan kartu terbaru, atau hubungi panitia.',
    'number' => 'Nomor pendaftaran',
    'name' => 'Nama calon murid',
    'classType' => 'Kelas pilihan',
    'wave' => 'Gelombang',
    'staff' => 'Buka data pendaftar',
    'attendanceTitle' => 'Kehadiran tes',
    'attendanceNone' => 'Belum dapat jadwal tes.',
    'attendanceArrange' => 'Atur jadwal tes',
    'attendancePending' => 'Belum tercatat hadir.',
    'attendancePresent' => 'Sudah tercatat hadir.',
    'attendanceFinished' => 'Sudah selesai tes.',
    'attendanceAbsent' => 'Tercatat tidak hadir.',
    'attendanceArrived' => 'Datang pukul {0}',
    'attendanceRecord' => 'Catat Hadir',
    'attendanceOpen' => 'Buka daftar sesi ini',
    'attendanceSession' => 'Sesi tes',
    'attendanceRoom' => 'Ruang',
    'privacy' => 'Halaman ini hanya menampilkan data seperlunya untuk memeriksa kartu.',
];
