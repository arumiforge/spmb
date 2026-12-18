<?php

declare(strict_types=1);

// R9 billing (D-230): texts of b1 (the school's Langganan page). Indonesian only (platform and staff screens).
return [
    'title' => 'Langganan',

    // R9 gate (a3, D-232): the subscription banner for staff, refused changes and the stopped page.
    'banner' => [
        'grace' => [
            'title' => 'Masa langganan sudah habis',
            'message' => 'Masa langganan sekolah berakhir pada {date}. Untuk sementara, semua fitur masih bisa dipakai.',
        ],
        'readOnly' => [
            'title' => 'Data hanya bisa dilihat',
            'message' => 'Masa langganan sekolah berakhir pada {date}. Untuk sementara, data hanya bisa dilihat dan diunduh, dan pendaftaran baru ditutup.',
        ],
        'suspended' => [
            'title' => 'Layanan sekolah berhenti sementara',
            'message' => 'Masa langganan sekolah berakhir pada {date}. Halaman sekolah dan pendaftaran sedang ditutup.',
        ],
        'pay' => 'Perpanjang langganan supaya semuanya kembali normal.',
        'ask' => 'Minta Super Admin sekolah untuk memperpanjang langganan.',
        'action' => 'Buka halaman Langganan',
    ],
    'readOnly' => [
        'refused' => 'Perubahan belum bisa disimpan karena masa langganan sekolah sudah habis. Data masih bisa dilihat dan diunduh.',
        'publicTitle' => 'Belum bisa dikirim',
        'publicMessage' => 'Untuk sementara, sekolah ini belum menerima pendaftaran atau perubahan data lewat situs. Silakan hubungi sekolah secara langsung.',
    ],
    'stopped' => [
        'title' => 'Layanan sekolah ini sedang berhenti sementara',
        'message' => 'Halaman ini belum bisa dibuka untuk sementara. Silakan coba lagi nanti, atau hubungi sekolah secara langsung.',
        'pay' => 'Anda bisa memperpanjang langganan sekolah di halaman Langganan.',
        'signOut' => 'Keluar',
    ],
];
