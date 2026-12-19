<?php

declare(strict_types=1);

/**
 * R9 billing (D-230): "Langganan" (`/langganan` on the central hosts), every school's subscription, its history and
 * the Platform Admin's manual actions. Platform Admin screens are Indonesian only and may use technical terms
 * (CLAUDE.md). Server messages use `:name` placeholders; page text uses `{0}` (filled by useT()). Status and history
 * labels come from SubscriptionStatus::label() and SubscriptionEventType::label().
 */
return [
    'title' => 'Langganan sekolah',
    'description' => 'Langganan setiap sekolah: paket, status, dan batas masa berlaku. Buka sekolah untuk melihat riwayat dan mengubahnya.',
    'showDescription' => 'Langganan, riwayat perubahan, dan tindakan manual. Setiap tindakan wajib diberi alasan dan tercatat di riwayat.',

    // Flash messages (server).
    'started' => 'Langganan :name sudah dimulai.',
    'extended' => 'Masa berlaku langganan :name sudah diperpanjang.',
    'planChanged' => 'Paket :name sudah diganti.',
    'suspended' => 'Langganan :name sudah dihentikan.',
    'activated' => 'Langganan :name sudah aktif lagi.',
    'archived' => 'Langganan :name sudah diarsipkan.',
    'refused' => 'Tindakan ini tidak bisa dilakukan untuk status langganan sekarang.',
    'alreadyStarted' => 'Sekolah ini sudah punya langganan.',
    'noSubscription' => 'Sekolah ini belum punya langganan. Mulai langganan dulu.',
    'provisioning' => 'Langganan bisa dimulai setelah penyiapan sekolah selesai.',

    'none' => 'Belum berlangganan',
    'noPlan' => 'Tanpa paket (batas dasar)',
    'held' => 'Ditahan',
    'heldHint' => 'Ditahan sejak {0} karena gelombang pendaftaran dibuka: {1}',

    'list' => [
        'search' => 'Cari nama atau kode sekolah',
        'school' => 'Sekolah',
        'plan' => 'Paket',
        'status' => 'Status',
        'allStatuses' => 'Semua status',
        'endsOn' => 'Berlaku sampai',
        'open' => 'Buka',
        'openLabel' => 'Buka langganan {0}',
        'emptyTitle' => 'Tidak ada sekolah yang cocok',
        'emptyDescription' => 'Coba ubah kata pencarian atau saringan.',
    ],

    'show' => [
        'current' => 'Langganan saat ini',
        'payments' => 'Pembayaran sekolah ini',
        'plan' => 'Paket',
        'status' => 'Status',
        'startsOn' => 'Mulai',
        'endsOn' => 'Berlaku sampai',
        'statusSince' => 'Status sejak',
        'today' => 'Hari ini (zona waktu sekolah)',
        'schoolPage' => 'Halaman sekolah',
        'noneTitle' => 'Belum ada langganan',
        'noneDescription' => 'Sekolah ini memakai batas paket dasar sampai langganan dimulai.',
        'billing' => 'Tagihan dan pembayaran',
        'billingEmpty' => 'Tagihan dan pembayaran tampil di halaman Pembayaran.',
        'history' => 'Riwayat',
        'historyEmpty' => 'Belum ada riwayat.',
        'reason' => 'Alasan: {0}',
        'by' => 'Oleh {0}',
        'system' => 'Sistem',
        'endsOnChange' => 'Berlaku sampai: {0} → {1}',
        'planChange' => 'Paket: {0} → {1}',
        'statusChange' => 'Status: {0} → {1}',
        'empty' => '-',
    ],

    'actions' => [
        'title' => 'Tindakan',
        'start' => 'Mulai langganan',
        'startDescription' => 'Buat langganan pertama sekolah ini.',
        'extend' => 'Perpanjang',
        'extendDescription' => 'Geser batas masa berlaku. Langganan yang sudah lewat masa berlaku langsung aktif lagi.',
        'changePlan' => 'Ganti paket',
        'changePlanDescription' => 'Batas paket baru langsung berlaku. Paket yang dipensiunkan tidak bisa dipilih.',
        'suspend' => 'Hentikan',
        'suspendDescription' => 'Sekolah tidak bisa memakai portal sampai diaktifkan lagi. Data tetap aman.',
        'activate' => 'Aktifkan',
        'activateDescription' => 'Langganan kembali aktif. Batas masa berlaku tidak berubah; perpanjang kalau perlu.',
        'archive' => 'Arsipkan',
        'archiveDescription' => 'Untuk sekolah yang berhenti berlangganan. Data tidak dihapus.',
        'submit' => 'Simpan',
        'cancel' => 'Batal',
    ],

    'fields' => [
        'plan' => 'Paket',
        'status' => 'Status awal',
        'startsOn' => 'Tanggal mulai',
        'endsOn' => 'Berlaku sampai',
        'to' => 'Perpanjang sampai',
        'reason' => 'Alasan',
    ],

    'hints' => [
        'reason' => 'Tercatat di riwayat langganan. Paling panjang 500 huruf.',
        'to' => 'Sekarang berlaku sampai {0}.',
    ],

    'validation' => [
        'reasonRequired' => 'Tulis alasannya.',
        'reasonTooLong' => 'Alasan paling panjang 500 huruf.',
        'planRequired' => 'Pilih paket.',
        'planUnknown' => 'Pilih paket dari daftar. Paket yang dipensiunkan tidak bisa dipilih.',
        'planSame' => 'Pilih paket yang berbeda dari paket sekarang.',
        'statusUnknown' => 'Pilih masa coba atau aktif.',
        'dateRequired' => 'Isi tanggal.',
        'dateFormat' => 'Periksa lagi tanggalnya.',
        'endsBeforeStart' => 'Tanggal berlaku sampai tidak boleh sebelum tanggal mulai.',
        'toNotLater' => 'Tanggal baru harus sesudah batas masa berlaku sekarang.',
    ],
];
