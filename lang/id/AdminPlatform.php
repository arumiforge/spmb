<?php

declare(strict_types=1);

/**
 * "Admin platform" (`/admin-platform` on the central hosts): Platform Admin accounts. Platform Admin screens are
 * Indonesian only and may use technical terms (CLAUDE.md); en/ar fall back to these lines.
 * Server messages use `:name` placeholders; page text uses `{0}` (filled by useT()).
 */
return [
    'title' => 'Admin platform',
    'description' => 'Akun tim Arumi Studios yang mengelola portal. Semua admin platform wajib memakai verifikasi dua langkah.',
    'add' => 'Tambah admin',
    'editTitle' => 'Ubah admin platform',
    'you' => 'Anda',

    // Flash messages (server).
    'created' => 'Akun admin :name sudah dibuat.',
    'updated' => 'Perubahan untuk :name sudah disimpan.',
    'deactivated' => 'Akun :name sudah dinonaktifkan. Sesi :name yang masih terbuka berakhir saat halaman berikutnya dibuka.',
    'activated' => 'Akun :name sudah aktif lagi.',
    'passwordReset' => 'Kata sandi baru untuk :name sudah dibuat.',
    'twoFactorDisabled' => 'Verifikasi dua langkah untuk :name sudah dimatikan. :name wajib memasangnya lagi saat masuk.',

    'fields' => [
        'name' => 'Nama lengkap',
        'email' => 'Email',
    ],

    'hints' => [
        'name' => 'Nama yang tampil di layar dan di catatan perubahan.',
        'email' => 'Dipakai untuk masuk ke portal.',
    ],

    'validation' => [
        'nameRequired' => 'Isi nama lengkap.',
        'nameTooLong' => 'Nama paling panjang 100 huruf.',
        'emailRequired' => 'Isi email.',
        'emailFormat' => 'Periksa lagi penulisan email.',
        'emailTaken' => 'Email ini sudah dipakai admin lain.',
    ],

    'policy' => [
        'self' => 'Anda tidak bisa menonaktifkan akun Anda sendiri.',
        'selfSecurity' => 'Untuk akun Anda sendiri, ganti kata sandi dan atur verifikasi dua langkah lewat menu akun.',
        'alreadyInactive' => 'Akun ini sudah nonaktif.',
        'alreadyActive' => 'Akun ini sudah aktif.',
        'twoFactorOff' => 'Verifikasi dua langkah akun ini memang belum aktif.',
        'lastAdmin' => 'Ini admin platform aktif terakhir. Tambahkan atau aktifkan admin lain dulu.',
    ],

    'list' => [
        'search' => 'Cari nama atau email',
        'status' => 'Status',
        'allStatuses' => 'Semua status',
        'twoFactor' => 'Verifikasi dua langkah',
        'passkeys' => 'Passkey',
        'passkeyCount' => '{0} passkey',
        'noPasskeys' => 'Belum ada',
        'lastLogin' => 'Terakhir masuk',
        'neverLoggedIn' => 'Belum pernah',
        'edit' => 'Kelola',
        'editLabel' => 'Kelola akun {0}',
        'emptyTitle' => 'Tidak ada admin yang cocok',
        'emptyDescription' => 'Coba ubah kata pencarian atau saringan.',
    ],

    'status' => [
        'active' => 'Aktif',
        'inactive' => 'Nonaktif',
        'twoFactorOn' => 'Aktif',
        'twoFactorOff' => 'Belum aktif',
    ],

    'form' => [
        'createDescription' => 'Setelah disimpan, portal membuat kata sandi sementara. Berikan kepada orangnya; saat pertama masuk ia wajib menggantinya dan memasang verifikasi dua langkah.',
        'editDescription' => 'Ubah nama dan email, atau atur akses akun ini.',
        'account' => 'Data akun',
        'save' => 'Simpan',
        'create' => 'Simpan admin',
        'cancel' => 'Batal',
    ],

    'temporaryPassword' => [
        'title' => 'Kata sandi sementara untuk {0}',
        'body' => 'Berikan kata sandi ini kepada {0} lewat jalur yang aman. Kata sandi ini hanya tampil sekali. Saat pertama masuk, {0} wajib menggantinya dan memasang verifikasi dua langkah.',
        'copy' => 'Salin',
        'copied' => 'Tersalin',
        'done' => 'Sudah saya catat',
    ],

    'actions' => [
        'title' => 'Tindakan akun',
        'statusActive' => 'Akun ini aktif dan bisa masuk.',
        'statusInactive' => 'Akun ini nonaktif dan tidak bisa masuk.',
        'twoFactorOn' => 'Verifikasi dua langkah aktif.',
        'twoFactorOff' => 'Verifikasi dua langkah belum aktif. Ia wajib memasangnya saat masuk.',
        'deactivate' => 'Nonaktifkan akun',
        'deactivateTitle' => 'Nonaktifkan akun {0}?',
        'deactivateDescription' => '{0} tidak bisa masuk lagi, dan sesinya yang masih terbuka berakhir. Akun bisa diaktifkan lagi kapan saja.',
        'activate' => 'Aktifkan lagi',
        'activateTitle' => 'Aktifkan lagi akun {0}?',
        'activateDescription' => '{0} bisa masuk lagi dengan kata sandi lamanya.',
        'resetPassword' => 'Buat kata sandi baru',
        'resetPasswordTitle' => 'Buat kata sandi baru untuk {0}?',
        'resetPasswordDescription' => 'Kata sandi lama tidak berlaku lagi. Kata sandi baru tampil sekali, dan {0} wajib menggantinya saat masuk.',
        'disableTwoFactor' => 'Matikan verifikasi dua langkah',
        'disableTwoFactorTitle' => 'Matikan verifikasi dua langkah untuk {0}?',
        'disableTwoFactorDescription' => 'Lakukan ini hanya jika {0} kehilangan aplikasi kodenya dan kode cadangannya. {0} wajib memasangnya lagi saat membuka portal berikutnya.',
    ],

    'menu' => [
        'home' => 'Beranda',
        'schools' => 'Sekolah',
        'plans' => 'Paket',
        'subscriptions' => 'Langganan',
        'payments' => 'Pembayaran',
        'server' => 'Kondisi server',
        'queues' => 'Antrean (Horizon)',
        'ai' => 'Koneksi AI',
        'settings' => 'Pengaturan platform',
        'support' => 'Akses dukungan',
        'admins' => 'Admin platform',
        'reference' => 'Data referensi',
    ],
];
