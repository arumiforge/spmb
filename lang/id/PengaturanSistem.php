<?php

declare(strict_types=1);

/**
 * PengaturanSistem: technical settings, PDF engines and module switches (D-224, `sistem.pengaturan`,
 * `sistem.modul`). Super Admin pages, so technical words are allowed. Field labels come from the settings
 * catalogue. id, en and ar carry the same keys; `{name}` placeholders are filled in the browser, `:name` ones on the
 * server.
 */
return [
    'system' => [
        'title' => 'Pengaturan sistem',
        'description' => 'Pengaturan teknis sekolah ini. Kode rahasia tidak pernah ditampilkan lagi setelah disimpan.',
    ],
    'groups' => [
        'registration' => [
            'title' => 'Pendaftaran',
            'description' => 'Perlindungan formulir pendaftaran dari robot.',
        ],
        'documents' => [
            'title' => 'Berkas dan foto',
            'description' => 'Foto yang diunggah diperkecil otomatis dengan aturan ini.',
        ],
        'messages' => [
            'title' => 'Pesan WhatsApp',
            'description' => 'Layanan pengirim, nomor, dan kecepatan kirim pesan.',
        ],
    ],
    'choices' => [
        'messages' => [
            'driver' => [
                'none' => 'Tidak dikirim',
                'fake' => 'Uji coba (pesan tidak benar-benar terkirim)',
                'fonnte' => 'Fonnte',
            ],
        ],
    ],
    'pdf' => [
        'title' => 'Pembuatan PDF',
        'description' => 'Pilih mesin pembuat PDF untuk setiap dokumen dan mesin cadangan saat mesin utama gagal.',
        'sections' => [
            'documents' => 'Mesin per dokumen',
            'documentsHelp' => 'Mesin yang dipakai pertama kali untuk setiap dokumen.',
            'fallback' => 'Mesin cadangan',
            'fallbackHelp' => 'Dicoba berurutan jika mesin utama gagal.',
            'engines' => 'Mesin yang tersedia',
        ],
        'engines' => [
            'gotenberg' => 'Gotenberg',
            'mpdf' => 'mPDF',
            'browser' => 'Browser pengguna',
        ],
        'hints' => [
            'gotenberg' => 'Dibuat di server, hasil paling rapi.',
            'mpdf' => 'Dibuat di server, ringan dan cepat.',
            'browser' => 'Dicetak dari browser pengguna lewat menu cetak.',
        ],
        'notInPlan' => 'Belum termasuk paket sekolah Anda',
    ],
    'modules' => [
        'title' => 'Fitur',
        'description' => 'Nyalakan atau matikan fitur sesuai kebutuhan sekolah. Fitur inti selalu aktif.',
        'core' => ':name selalu aktif dan tidak bisa dimatikan.',
        'enabled' => ':name sudah diaktifkan.',
        'disabled' => ':name sudah dimatikan.',
        'notInPlan' => 'Fitur :name belum termasuk dalam paket sekolah Anda.',
        'coreBadge' => 'Selalu aktif',
        'on' => 'Aktif',
        'off' => 'Mati',
        'notInPlanBadge' => 'Di luar paket',
        'toggle' => 'Aktifkan {name}',
        'confirmOffTitle' => 'Matikan {name}?',
        'confirmOffBody' => 'Menu dan halaman {name} akan disembunyikan. Datanya tetap tersimpan dan muncul lagi saat fitur diaktifkan kembali.',
        'confirmOff' => 'Matikan',
        'coreSection' => 'Fitur inti',
        'optionalSection' => 'Fitur pilihan',
        'empty' => 'Belum ada fitur pilihan.',
    ],
];
