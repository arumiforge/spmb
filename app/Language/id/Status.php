<?php

/**
 * Labels of shared status codes (stored in English in the database, shown in
 * Indonesian). Used by Pendaftaran, Berkas, Kartu and the public pages; see
 * status_badge_for() in ui_helper. Friendly Indonesian, see the spmb-copy skill.
 */
return [
    'applicant' => [
        'registered' => 'Terdaftar',
        'verified'   => 'Sudah diperiksa',
        'cancelled'  => 'Dibatalkan',
    ],
    'documents' => [
        'incomplete' => 'Belum lengkap',
        'pending'    => 'Menunggu diperiksa',
        'to_follow'  => 'Ada yang menyusul',
        'complete'   => 'Lengkap',
    ],
    'document' => [
        'belum'            => 'Belum diserahkan',
        'diunggah'         => 'Menunggu diperiksa',
        'diterima'         => 'Diterima',
        'ditolak'          => 'Ditolak',
        'perlu_diperbaiki' => 'Perlu diperbaiki',
    ],
    'method' => [
        'mandiri' => 'Daftar sendiri',
        'dibantu' => 'Dibantu di sekolah',
    ],
    'test' => [
        'unscheduled' => 'Belum dijadwalkan',
        'scheduled'   => 'Sudah dijadwalkan',
        'pending'     => 'Belum tes',
        'present'     => 'Hadir',
        'absent'      => 'Tidak hadir',
        'finished'    => 'Selesai tes',
        'rescheduled' => 'Dijadwalkan ulang',
    ],
    'gender' => [
        'L' => 'Laki-laki',
        'P' => 'Perempuan',
    ],
];
