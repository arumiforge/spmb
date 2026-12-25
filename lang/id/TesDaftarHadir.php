<?php

declare(strict_types=1);

/** TesDaftarHadir: the printed attendance sheet of one test session (D-153, D-268). */
return [
    'title' => 'Daftar Hadir Tes :date',
    'heading' => 'Daftar Hadir Tes Penempatan',
    'continued' => 'Daftar Hadir Tes Penempatan (lanjutan)',
    'facts' => [
        'session' => 'Sesi',
        'date' => 'Hari, tanggal',
        'time' => 'Jam',
        'room' => 'Ruang',
        'wave' => 'Gelombang',
    ],
    'waveAll' => 'Semua gelombang',
    'columns' => [
        'seat' => 'Kursi',
        'number' => 'No. Pendaftaran',
        'name' => 'Nama Peserta',
        'gender' => 'L/P',
        'classType' => 'Kelas',
        'signature' => 'Tanda Tangan',
        'note' => 'Ket.',
    ],
    'empty' => 'Belum ada peserta di sesi ini.',
    'total' => 'Jumlah peserta: :total (laki-laki :male, perempuan :female)',
    'count' => 'Hadir: ..........   Tidak hadir: ..........',
    'supervisor' => 'Pengawas Ruang',
    'place' => '...................., ....................',
    'name' => '(.......................................)',
    'printed' => 'Dicetak :date',
    'page' => 'Halaman :page dari :pages',
];
