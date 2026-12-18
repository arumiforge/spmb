<?php

declare(strict_types=1);

/**
 * "Pengaturan platform" (`/pengaturan-platform` on the central hosts): the `platform.*` keys of the settings
 * catalogue (rewrite plan §5.1). Platform Admin screens are Indonesian only and may use technical terms (CLAUDE.md);
 * en/ar fall back to these lines. Server messages use `:name` placeholders; page text uses `{0}` (filled by useT()).
 * A group or field without a line here still shows: the page falls back to the group's code and the catalogue label.
 */
return [
    'title' => 'Pengaturan platform',
    'description' => 'Identitas usaha, langganan, dan layanan luar yang dipakai semua sekolah. Nilai yang diatur oleh server hanya bisa dilihat di sini.',

    'groups' => [
        'identity' => [
            'title' => 'Identitas usaha',
            'description' => 'Dipakai di tagihan, kuitansi, dan email ke sekolah.',
        ],
        'subscription' => [
            'title' => 'Langganan',
            'description' => 'Masa coba, masa tenggang, dan pengingat sebelum langganan sekolah berakhir.',
        ],
        'support' => [
            'title' => 'Akses bantuan',
            'description' => 'Batas izin yang bisa diberikan sekolah kepada Admin Platform.',
        ],
        'ai' => [
            'title' => 'AI',
            'description' => 'Koneksi Prism ke penyedia AI, dipakai berurutan. Variabel AI_ENABLED di server menang.',
        ],
        'mail' => [
            'title' => 'Email',
            'description' => 'Server SMTP untuk email platform. Variabel MAIL_* di server menang.',
        ],
        'whatsapp' => [
            'title' => 'WhatsApp',
            'description' => 'Perangkat Fonnte milik platform untuk pengingat langganan.',
        ],
        'cloudflare' => [
            'title' => 'Cloudflare',
            'description' => 'Akun dan tunnel untuk menghubungkan domain sekolah. Token API hanya diatur di server.',
        ],
        'storage' => [
            'title' => 'Penyimpanan berkas',
            'description' => 'Disk lokal atau penyimpanan S3 (misalnya Cloudflare R2). Variabel STORAGE_* di server menang.',
        ],
        'turnstile' => [
            'title' => 'Turnstile',
            'description' => 'Kunci Cloudflare Turnstile untuk formulir publik.',
        ],
        'pdf' => [
            'title' => 'PDF',
            'description' => 'Alamat layanan Gotenberg untuk membuat PDF.',
        ],
        'backup' => [
            'title' => 'Cadangan',
            'description' => 'Hanya diatur di server. Di sini hanya terlihat sudah diisi atau belum.',
        ],
        'locale' => [
            'title' => 'Bahasa dan waktu',
            'description' => 'Nilai awal untuk sekolah baru.',
        ],
    ],

    'hints' => [
        'identity' => [
            'bank_accounts' => 'Format JSON, contoh: [{"bank": "BSI", "number": "1234567890", "holder": "Nama pemilik"}].',
            'logo' => 'Alamat berkas logo. Unggah logo lewat halaman ini menyusul.',
        ],
        'subscription' => [
            'reminder_days' => 'Pisahkan dengan koma, contoh: 30, 14, 7, 3, 1.',
        ],
        'ai' => [
            'providers' => 'Format JSON, contoh: [{"driver": "anthropic", "model": "…", "key": "…"}]. Urutan daftar = urutan cadangan.',
        ],
        'whatsapp' => [
            'device' => 'Nomor WhatsApp yang tersambung ke Fonnte.',
        ],
    ],

    'page' => [
        'railLabel' => 'Isi halaman',
        'save' => 'Simpan',
        'none' => 'Tidak diisi',
        'filled' => 'Tersimpan',
        'empty' => 'Belum diisi',
        'secretPlaceholder' => 'Isi untuk mengganti',
        'secretHint' => 'Nilai rahasia tidak pernah ditampilkan. Biarkan kosong agar nilai lama tetap dipakai.',
        'clear' => 'Hapus nilai yang tersimpan',
        'lockedEnv' => 'Diatur oleh server lewat {0}. Ubah di file .env server, bukan di sini.',
        'lockedServer' => 'Hanya bisa diatur di server lewat {0}.',
        'emptyValue' => '(kosong)',
        'yes' => 'Ya',
        'no' => 'Tidak',
    ],

    'errors' => [
        'locked' => ':attribute diatur oleh server, tidak bisa diubah di sini.',
        'json' => ':attribute harus berupa JSON yang benar.',
    ],

    'flash' => [
        'saved' => 'Pengaturan :group disimpan.',
        'unchanged' => 'Tidak ada yang berubah di :group.',
    ],
];
