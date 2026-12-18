<?php

declare(strict_types=1);

/**
 * R9 billing (D-230): the "Langganan & pembayaran" section of the Platform Admin home (`/` on a central host).
 * Platform Admin screens are Indonesian only and may use technical terms (CLAUDE.md). `{0}` placeholders are filled
 * in on the page; status labels come from SubscriptionStatus::label().
 */
return [
    'title' => 'Langganan & pembayaran',
    'all' => 'Lihat semua langganan',
    'filterLabel' => 'Lihat langganan berstatus {0}',
    'held' => '{0} sekolah ditahan karena gelombang pendaftaran masih dibuka',
    'heldNone' => 'Tidak ada sekolah yang ditahan karena gelombang pendaftaran.',

    'ending' => [
        'title' => 'Segera berakhir',
        'description' => 'Langganan yang berakhir dalam {0} hari ke depan.',
        'endsOn' => 'Berakhir {0}',
        'noPlan' => 'Tanpa paket',
        'open' => 'Buka langganan {0}',
        'more' => 'Dan {0} langganan lain yang segera berakhir.',
        'emptyTitle' => 'Tidak ada yang segera berakhir',
        'emptyDescription' => 'Belum ada langganan yang berakhir dalam {0} hari ke depan.',
    ],

    'pending' => [
        'title' => 'Pembayaran menunggu diperiksa',
        'description' => 'Bukti bayar dari sekolah yang paling lama menunggu tampil lebih dulu.',
        'submitted' => 'Dikirim {0}',
        'open' => 'Periksa pembayaran {0}',
        'all' => 'Lihat semua ({0})',
        'more' => 'Dan {0} pembayaran lain yang menunggu.',
        'emptyTitle' => 'Tidak ada pembayaran yang menunggu',
        'emptyDescription' => 'Pembayaran baru dari sekolah akan muncul di sini.',
    ],

    'confirmed' => [
        'title' => 'Diterima bulan ini',
        'description' => 'Jumlah pembayaran yang sudah diterima pada {0}.',
    ],
];
