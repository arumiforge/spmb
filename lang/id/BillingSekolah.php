<?php

declare(strict_types=1);

// R9 billing (D-230): texts of b1 (the school's Langganan page). Indonesian only (platform and staff screens).
return [
    'title' => 'Langganan',

    // R9 b1 (D-233): the Langganan page, its upload form and its messages.
    'page' => [
        'description' => 'Paket sekolah, batas masa langganan, tagihan, dan pembayaran.',
        'current' => 'Langganan sekarang',
        'plan' => 'Paket',
        'price' => 'Biaya',
        'endsOn' => 'Berlaku sampai',
        'noneTitle' => 'Langganan belum diatur',
        'noneDescription' => 'Tim portal belum mengatur langganan sekolah ini. Silakan hubungi tim portal.',
        'status' => [
            'trial' => ['label' => 'Masa coba', 'hint' => 'Sekolah sedang mencoba layanan ini. Bayar sebelum masa coba selesai supaya layanan tetap berjalan.'],
            'active' => ['label' => 'Aktif', 'hint' => 'Semua fitur bisa dipakai.'],
            'grace' => ['label' => 'Perlu diperpanjang', 'hint' => 'Masa langganan sudah habis. Untuk sementara, semua fitur masih bisa dipakai.'],
            'read_only' => ['label' => 'Hanya bisa dilihat', 'hint' => 'Data hanya bisa dilihat dan diunduh, dan pendaftaran baru ditutup sampai langganan diperpanjang.'],
            'suspended' => ['label' => 'Berhenti sementara', 'hint' => 'Halaman sekolah dan pendaftaran ditutup sampai langganan diperpanjang.'],
            'archived' => ['label' => 'Sudah berakhir', 'hint' => 'Langganan sekolah sudah berakhir. Silakan hubungi tim portal.'],
        ],
        'period' => [
            'monthly' => 'per bulan',
            'yearly' => 'per tahun',
            'academic_year' => 'per tahun ajaran',
        ],
        'invoice' => [
            'title' => 'Tagihan yang perlu dibayar',
            'none' => 'Belum ada tagihan yang perlu dibayar.',
            'create' => 'Buat tagihan',
            'createHint' => 'Buat tagihan kalau sekolah ingin membayar untuk masa berikutnya. Tagihan juga dibuat sendiri saat Anda mengirim bukti bayar.',
            'number' => 'Nomor tagihan',
            'period' => 'Masa langganan',
            'amount' => 'Jumlah',
            'dueOn' => 'Bayar paling lambat',
            'download' => 'Unduh tagihan',
        ],
        'pay' => [
            'title' => 'Kirim bukti bayar',
            'description' => 'Setelah membayar, isi formulir ini dan lampirkan foto atau berkas bukti bayar. Tim portal akan memeriksanya.',
            'pending' => 'Bukti bayar Anda sedang diperiksa. Anda bisa mengirim bukti baru setelah pemeriksaan selesai.',
            'closed' => 'Bukti bayar belum bisa dikirim. Silakan hubungi tim portal.',
            'amount' => 'Jumlah yang dibayar (Rp)',
            'paidOn' => 'Tanggal bayar',
            'method' => 'Cara bayar',
            'reference' => 'Nomor referensi',
            'referenceHint' => 'Boleh dikosongkan. Contoh: nomor transaksi di bukti transfer.',
            'note' => 'Catatan',
            'noteHint' => 'Boleh dikosongkan.',
            'proof' => 'Bukti bayar',
            'proofHint' => 'Foto (JPG, PNG, WebP) atau PDF.',
            'submit' => 'Kirim bukti bayar',
        ],
        'invoices' => [
            'title' => 'Daftar tagihan',
            'empty' => 'Belum ada tagihan.',
        ],
        'payments' => [
            'title' => 'Riwayat pembayaran',
            'empty' => 'Belum ada pembayaran.',
            'sentAt' => 'Dikirim',
            'paidOn' => 'Dibayar',
            'method' => 'Cara bayar',
            'reference' => 'Referensi',
            'invoice' => 'Tagihan',
            'rejected' => 'Alasan ditolak: {reason}',
            'extended' => 'Langganan diperpanjang sampai {date}.',
            'receipt' => 'Unduh kuitansi',
        ],
        'invoiceReady' => 'Tagihan :number sudah dibuat.',
        'sent' => 'Bukti bayar sudah terkirim. Tim portal akan memeriksanya.',
        'refused' => [
            'noSubscription' => 'Langganan sekolah belum diatur. Silakan hubungi tim portal.',
            'pending' => 'Masih ada bukti bayar yang sedang diperiksa. Tunggu sampai pemeriksaan selesai, lalu kirim lagi.',
        ],
    ],
    'validation' => [
        'amount' => 'Isi jumlah yang dibayar dengan angka, misalnya 1500000.',
        'paidOn' => 'Pilih tanggal bayar.',
        'paidOnFuture' => 'Tanggal bayar tidak boleh lewat dari hari ini.',
        'method' => 'Pilih cara bayar.',
        'reference' => 'Nomor referensi paling banyak 100 huruf.',
        'note' => 'Catatan paling banyak 500 huruf.',
        'proof' => 'Lampirkan bukti bayar.',
        'proofType' => 'Bukti bayar harus berupa foto (JPG, PNG, WebP) atau PDF.',
        'proofSize' => 'Ukuran bukti bayar paling besar :size.',
    ],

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
