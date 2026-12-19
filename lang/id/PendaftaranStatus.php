<?php

declare(strict_types=1);

/**
 * Cek Status and the private link (D-245). English keys, friendly values (spmb-copy); id, en and ar carry the same
 * keys. `page.*` is read by the page; `title` and `errors.*` by the server. `errors.failed` is the one message for
 * every failed try (wrong number, wrong date, both, or a private link that no longer works): never add a hint.
 */
return [
    'title' => 'Cek Status Pendaftaran',
    'errors' => [
        'failed' => 'Data pendaftaran tidak ditemukan. Periksa lagi nomor pendaftaran dan tanggal lahir, lalu coba lagi.',
        'throttled' => 'Terlalu banyak percobaan. Tunggu satu menit, lalu coba lagi.',
        'turnstile' => 'Pemeriksaan keamanan belum berhasil. Silakan coba lagi.',
    ],
    'page' => [
        'heading' => 'Cek Status Pendaftaran',
        'lead' => 'Masukkan nomor pendaftaran dan tanggal lahir calon murid untuk melihat perkembangan pendaftaran.',
        'number' => 'Nomor pendaftaran',
        'numberHelp' => 'Nomor ini ada di halaman setelah mengirim pendaftaran dan di kartu pendaftaran.',
        'birthDate' => 'Tanggal lahir calon murid',
        'submit' => 'Cek Status',
        'checking' => 'Memeriksa…',
        'numberNeeded' => 'Isi nomor pendaftaran.',
        'birthNeeded' => 'Isi tanggal lahir calon murid.',
        'expired' => 'Demi keamanan data, halaman data pendaftaran ditutup karena lama tidak dipakai. Silakan masuk lagi.',
        'signedOut' => 'Anda sudah keluar dari data pendaftaran.',
        'linkTip' => 'Punya tautan pribadi dari halaman setelah mendaftar? Buka tautan itu untuk langsung melihat data.',
        'forgot' => 'Lupa nomor pendaftaran? Hubungi panitia dan sebutkan nama lengkap serta tanggal lahir calon murid.',
        'notYet' => 'Belum mendaftar?',
        'register' => 'Daftar sekarang',
    ],
];
