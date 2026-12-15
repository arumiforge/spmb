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
    // Test scores (D-123, overhaul stage 12): test_results.status and test_summaries.status.
    'score' => [
        'draft'     => 'Draf',
        'approved'  => 'Disetujui',
        'published' => 'Diumumkan',
    ],
    'announcement' => [
        'draft'     => 'Draf',
        'approved'  => 'Terjadwal',
        'published' => 'Tayang',
    ],
    'admission' => [
        'draft'     => 'Draf',
        'approved'  => 'Disetujui',
        'published' => 'Diumumkan',
    ],
    'gender' => [
        'L' => 'Laki-laki',
        'P' => 'Perempuan',
    ],
    'channel' => [
        'public' => 'Formulir di website',
        'admin'  => 'Formulir cadangan',
    ],
    // Status areas filled by later modules (D-127); shown on staff pages from overhaul stage 8.
    'result' => [
        'none'      => 'Belum diumumkan',
        'published' => 'Sudah diumumkan',
    ],
    'reregistration' => [
        'belum'             => 'Belum daftar ulang',
        'dalam_proses'      => 'Sedang diproses',
        'sudah'             => 'Sudah daftar ulang',
        'mengundurkan_diri' => 'Mengundurkan diri',
        'batal'             => 'Batal',
    ],
    'payment' => [
        'belum_bayar' => 'Belum bayar',
        'cicilan'     => 'Mencicil',
        'lunas'       => 'Lunas',
        'lebih_bayar' => 'Lebih bayar',
        'bebas_biaya' => 'Bebas biaya',
    ],
    'equipment' => [
        'belum'    => 'Belum diterima',
        'sebagian' => 'Sebagian',
        'lengkap'  => 'Lengkap',
    ],
    'administration' => [
        'belum_lengkap' => 'Belum lengkap',
        'lengkap'       => 'Lengkap',
        'ditutup'       => 'Ditutup',
    ],
    'interview' => [
        'belum'                  => 'Belum wawancara',
        'dalam_proses'           => 'Sedang berjalan',
        'selesai'                => 'Selesai',
        'pengecualian_disetujui' => 'Dikecualikan',
    ],
];
