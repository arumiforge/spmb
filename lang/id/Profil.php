<?php

declare(strict_types=1);

/**
 * The own-account page "Profil saya" (`/profil`) on school hosts and the central host. Staff and platform pages are
 * Indonesian only. Server messages use `:name` placeholders; page text uses `{0}` (filled by useT()).
 * Friendly, plain Indonesian; see the spmb-copy skill.
 */
return [
    'title' => 'Profil Saya',
    'description' => 'Data akun Anda dan cara Anda masuk ke SPMB.',

    // Account data
    'accountTitle' => 'Data akun',
    'accountIntro' => 'Nama ini tampil di layar dan di catatan perubahan.',
    'name' => 'Nama lengkap',
    'username' => 'Nama pengguna',
    'email' => 'Email',
    'roles' => 'Peran',
    'empty' => 'Belum diisi',
    'loginHintStaff' => 'Nama pengguna dan email diatur oleh Admin Sekolah di menu Pengguna.',
    'loginHintPlatform' => 'Nama pengguna dan email diatur oleh Admin Platform lain.',
    'saveName' => 'Simpan Nama',
    'nameSaved' => 'Nama Anda sudah disimpan.',
    'nameRequired' => 'Isi nama lengkap Anda.',
    'nameTooLong' => 'Nama paling banyak 255 karakter.',

    // Password
    'passwordTitle' => 'Kata sandi',
    'passwordIntro' => 'Gunakan minimal 8 karakter. Hindari nama, email, atau tanggal lahir Anda.',
    'currentPassword' => 'Kata sandi sekarang',
    'newPassword' => 'Kata sandi baru',
    'confirmPassword' => 'Ulangi kata sandi baru',
    'savePassword' => 'Simpan Kata Sandi',
    'passwordSaved' => 'Kata sandi baru sudah disimpan. Pakai kata sandi ini saat masuk berikutnya.',
    'passwordWrong' => 'Kata sandi sekarang belum sesuai.',
    'currentRequired' => 'Isi kata sandi Anda sekarang.',
    'newRequired' => 'Isi kata sandi baru.',
    'newTooShort' => 'Kata sandi baru minimal 8 karakter.',
    'newTooLong' => 'Kata sandi baru paling banyak 255 karakter.',
    'newSameAsCurrent' => 'Kata sandi baru harus berbeda dari kata sandi sekarang.',
    'passwordMismatch' => 'Ulangan kata sandi baru belum sama.',
    'showPassword' => 'Tampilkan kata sandi',
    'hidePassword' => 'Sembunyikan kata sandi',

    // Two-step verification
    'twoFactorTitle' => 'Verifikasi dua langkah',
    'twoFactorIntro' => 'Setelah memasukkan kata sandi, Anda juga memasukkan kode 6 angka dari aplikasi Google Authenticator di ponsel.',
    'twoFactorOn' => 'Aktif',
    'twoFactorOff' => 'Belum aktif',
    'twoFactorRequired' => 'Wajib untuk akun Anda, jadi tidak bisa dimatikan.',
    'twoFactorEnable' => 'Aktifkan Verifikasi Dua Langkah',
    'recoveryLeft' => 'Sisa kode cadangan: {0}. Setiap kode hanya bisa dipakai sekali.',
    'recoveryTitle' => 'Buat kode cadangan baru',
    'recoveryText' => 'Kode cadangan lama tidak bisa dipakai lagi. Kode baru hanya ditampilkan satu kali. Masukkan kata sandi untuk melanjutkan.',
    'recoveryButton' => 'Buat Kode Cadangan Baru',
    'disableTitle' => 'Matikan verifikasi dua langkah',
    'disableText' => 'Akun Anda hanya akan dilindungi kata sandi. Masukkan kata sandi untuk melanjutkan.',
    'disableButton' => 'Matikan',
    'disabled' => 'Verifikasi dua langkah sudah dimatikan.',
    'cannotDisable' => 'Akun Anda wajib memakai verifikasi dua langkah, jadi fitur ini tidak bisa dimatikan.',
    'notOn' => 'Verifikasi dua langkah belum aktif.',
    'confirmPasswordLabel' => 'Kata sandi Anda',
    'confirmRequired' => 'Isi kata sandi Anda untuk melanjutkan.',
    'cancel' => 'Batal',

    // Passkeys
    'passkeyTitle' => 'Passkey',
    'passkeyIntro' => 'Passkey memakai sidik jari, wajah, atau PIN perangkat Anda untuk masuk, tanpa kata sandi dan kode.',
    'passkeyEmpty' => 'Belum ada passkey.',
    'passkeyName' => 'Nama passkey',
    'passkeyNameHint' => 'Misalnya "Laptop kantor" atau "Ponsel saya".',
    'passkeyAdd' => 'Tambah Passkey',
    'passkeyWaiting' => 'Ikuti petunjuk di layar perangkat Anda…',
    'passkeyCreated' => 'Dibuat {0}',
    'passkeyLastUsed' => 'Terakhir dipakai {0}',
    'passkeyNeverUsed' => 'Belum pernah dipakai',
    'passkeyRemove' => 'Hapus',
    'passkeyRemoveLabel' => 'Hapus passkey {0}',
    'passkeyRemoveTitle' => 'Hapus passkey "{0}"?',
    'passkeyRemoveText' => 'Perangkat ini tidak bisa dipakai lagi untuk masuk dengan passkey. Anda tetap bisa masuk dengan kata sandi.',
    'passkeyCancelled' => 'Penambahan passkey dibatalkan.',
    'passkeyUnsupported' => 'Perangkat atau peramban ini belum mendukung passkey.',
    'passkeyFailed' => 'Passkey belum berhasil ditambahkan. Silakan coba lagi.',

    // Support users (D-209)
    'supportNotice' => 'Anda masuk sebagai tim dukungan. Kata sandi, verifikasi dua langkah, dan passkey akun ini tidak bisa diubah.',
    'supportRefused' => 'Akun dukungan tidak bisa mengubah data ini.',
];
