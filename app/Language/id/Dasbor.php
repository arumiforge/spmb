<?php

/**
 * Dashboard home (React page App/Dashboard, overhaul stage 8). Staff pages are Indonesian only.
 * Friendly, plain Indonesian; see the spmb-copy skill.
 */
return [
    'greeting'  => 'Selamat datang, {0}.',
    'intro'     => 'Ringkasan pekerjaan Anda hari ini.',
    'yourRoles' => 'Peran Anda',
    'year'      => 'Tahun ajaran {0}',

    'tiles' => [
        'total'          => 'Total pendaftar',
        'totalNote'      => 'Tidak termasuk yang dibatalkan',
        'today'          => 'Daftar hari ini',
        'complete'       => 'Berkas lengkap',
        'completeNote'   => '{0}% dari semua pendaftar',
        'duplicates'     => 'Mungkin data ganda',
        'duplicatesNote' => 'Perlu diperiksa panitia',
        'none'           => 'Belum ada pendaftar',
    ],

    'waves'        => 'Pendaftar per gelombang',
    'wavesEmpty'   => 'Belum ada gelombang di tahun ajaran ini.',
    'waveCount'    => '{0} pendaftar',
    'waveQuota'    => '{0} / {1} kuota',
    'classes'      => 'Pendaftar per kelas',
    'classesEmpty' => 'Belum ada kelas yang aktif.',
    'methods'      => 'Cara mendaftar',
    'online'       => 'Daftar sendiri',
    'offline'      => 'Dibantu di sekolah',
    'areas'        => 'Status pendaftar',
    'areaNames'    => [
        'status'    => 'Pendaftaran',
        'documents' => 'Berkas',
        'test'      => 'Tes',
    ],
    'openList'   => 'Buka data pendaftar',
    'backupForm' => 'Formulir cadangan',

    'queueTitle' => 'Berkas menunggu diperiksa',
    'queueEmpty' => 'Tidak ada berkas yang menunggu. Kerja bagus!',
    'queueCount' => '{0} berkas menunggu',
    'queueOpen'  => 'Periksa berkas',

    'sessionsTitle' => 'Sesi tes hari ini',
    'sessionsDate'  => '{0}',
    'sessionsEmpty' => 'Tidak ada sesi tes hari ini.',
    'sessionSeats'  => '{0} / {1} kursi',
    'sessionAttend' => 'Hadir {0} · Tidak hadir {1} · Belum {2}',
    'sessionOpen'   => 'Catat kehadiran',
    'sessionsAll'   => 'Semua sesi',

    'setupTitle'    => 'Persiapan sistem',
    'setupProgress' => '{0} dari {1} langkah selesai',
    'setupLeft'     => '{0} langkah wajib tersisa',
    'setupReady'    => 'Siap dipakai',
    'setupAllDone'  => 'Semua langkah sudah selesai. Sistem siap dipakai sepenuhnya.',
    'setupNext'     => 'Berikutnya: {0}',
    'setupDo'       => 'Kerjakan',
    'setupOptional' => 'Disarankan',

    'accountTitle' => 'Akun Anda',
    'twoFactorOn'  => 'Verifikasi dua langkah aktif.',
    'twoFactorOff' => 'Verifikasi dua langkah belum aktif. Nyalakan agar akun lebih aman.',
    'twoFactorSet' => 'Atur',
    'guide'        => 'Buka panduan penggunaan',

    // Daftar Ulang card (overhaul stage 15, D-160).
    'reregistration' => [
        'title'         => 'Daftar ulang',
        'eligible'      => '{0} calon murid diterima',
        'interviewDone' => 'Wawancara selesai',
        'empty'         => 'Belum ada calon murid yang diterima dan diumumkan.',
        'openList'      => 'Lihat data daftar ulang',
        'openLookup'    => 'Mulai daftar ulang',
    ],
];
