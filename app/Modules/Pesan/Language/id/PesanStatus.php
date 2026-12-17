<?php

/**
 * Shared texts of the Pesan module (coordinator, overhaul stage 14): delivery states and the "no provider"
 * fallback (D-125 step 1, D-139). Package files: PesanPengaturan.php (a1), Pesan.php (a2).
 */
return [
    'status' => [
        'queued'    => 'Menunggu dikirim',
        'sending'   => 'Sedang dikirim',
        'sent'      => 'Terkirim',
        'delivered' => 'Sampai',
        'read'      => 'Dibaca',
        'failed'    => 'Gagal',
    ],
    'noProvider' => [
        'title' => 'Layanan WhatsApp belum tersambung',
        'text'  => 'Pesan belum bisa dikirim otomatis. Gunakan tombol WhatsApp untuk membuka pesan siap kirim, lalu tekan kirim di WhatsApp.',
        'admin' => 'Minta Super Admin menyambungkan layanan WhatsApp di Pengaturan → Layanan WhatsApp.',
    ],
    'fake' => 'Mode uji coba: pesan tidak benar-benar dikirim.',
];
