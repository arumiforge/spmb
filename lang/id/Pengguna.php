<?php

declare(strict_types=1);

/**
 * Staff accounts (`/pengguna`) and the "Keamanan" page. Staff pages are Indonesian only.
 * Server messages use `:name` placeholders; page text uses `{0}` (filled by useT()).
 * Friendly, plain Indonesian; see the spmb-copy skill.
 */
return [
    'title' => 'Pengguna',
    'description' => 'Akun petugas sekolah yang bisa masuk ke SPMB.',
    'add' => 'Tambah pengguna',
    'editTitle' => 'Ubah pengguna',
    'you' => 'Anda',

    // Flash messages (server).
    'created' => 'Akun :name sudah dibuat.',
    'updated' => 'Perubahan untuk :name sudah disimpan.',
    'deactivated' => 'Akun :name sudah dinonaktifkan. :name tidak bisa masuk lagi sampai akunnya diaktifkan.',
    'activated' => 'Akun :name sudah aktif lagi.',
    'passwordReset' => 'Kata sandi baru untuk :name sudah dibuat.',
    'twoFactorDisabled' => 'Verifikasi dua langkah untuk :name sudah dimatikan.',

    'fields' => [
        'name' => 'Nama lengkap',
        'username' => 'Nama pengguna',
        'email' => 'Email',
        'roles' => 'Peran',
        'interview' => 'Akses wawancara',
    ],

    'hints' => [
        'name' => 'Nama yang tampil di layar dan di catatan perubahan.',
        'username' => 'Dipakai untuk masuk. Huruf kecil, angka, titik, garis bawah atau tanda hubung.',
        'email' => 'Boleh dikosongkan.',
        'roles' => 'Pilih satu peran atau lebih. Peran menentukan halaman yang bisa dibuka.',
        'superAdminLocked' => 'Hanya pemegang izin "Kelola Super Admin" yang bisa memberi atau mencabut peran ini.',
    ],

    'validation' => [
        'nameRequired' => 'Isi nama lengkap.',
        'nameTooLong' => 'Nama paling panjang 100 huruf.',
        'usernameRequired' => 'Isi nama pengguna.',
        'emailFormat' => 'Periksa lagi penulisan email.',
        'usernameFormat' => 'Nama pengguna 3 sampai 32 karakter: huruf kecil, angka, titik, garis bawah atau tanda hubung.',
        'usernameTaken' => 'Nama pengguna ini sudah dipakai. Coba nama lain.',
        'emailTaken' => 'Email ini sudah dipakai akun lain.',
        'rolesRequired' => 'Pilih minimal satu peran.',
        'interviewChoice' => 'Pilih salah satu akses wawancara.',
        'usernameOrEmail' => 'Isi nama pengguna atau email, supaya orangnya tetap bisa masuk.',
    ],

    'interview' => [
        'none' => 'Tidak ada',
        'view' => 'Boleh melihat hasil wawancara',
        'edit' => 'Boleh mengisi dan mengubah wawancara',
        'title' => 'Akses wawancara',
        'intro' => 'Wawancara berisi data pribadi keluarga, termasuk penghasilan. Akses ini diberikan langsung ke orangnya, bukan lewat peran.',
        'noneDescription' => 'Tidak bisa membuka hasil wawancara.',
        'viewDescription' => 'Bisa membaca hasil wawancara, tetapi tidak bisa mengubahnya.',
        'editDescription' => 'Bisa mengisi, mengubah dan membaca hasil wawancara.',
        'ownAccount' => 'Akses wawancara Anda sendiri hanya bisa diubah oleh pengguna lain.',
    ],

    'policy' => [
        'noPermission' => 'Anda tidak punya izin untuk tindakan ini.',
        'superAdminAccount' => 'Akun Super Admin hanya bisa diubah oleh pemegang izin "Kelola Super Admin".',
        'superAdminRole' => 'Peran Super Admin hanya bisa diberikan atau dicabut oleh pemegang izin "Kelola Super Admin".',
        'ownRoles' => 'Anda tidak bisa mengubah peran akun Anda sendiri.',
        'ownInterview' => 'Anda tidak bisa mengubah akses wawancara akun Anda sendiri.',
        'self' => 'Anda tidak bisa menonaktifkan akun Anda sendiri.',
        'selfProfile' => 'Untuk akun Anda sendiri, atur kata sandi dan verifikasi dua langkah di halaman Akun saya.',
        'alreadyInactive' => 'Akun ini sudah nonaktif.',
        'alreadyActive' => 'Akun ini sudah aktif.',
        'twoFactorOff' => 'Verifikasi dua langkah akun ini memang belum aktif.',
        'lastSuperAdmin' => 'Ini Super Admin aktif terakhir. Jadikan pengguna lain Super Admin dulu.',
    ],

    'list' => [
        'search' => 'Cari nama, nama pengguna atau email',
        'role' => 'Peran',
        'allRoles' => 'Semua peran',
        'status' => 'Status',
        'allStatuses' => 'Semua status',
        'twoFactor' => 'Verifikasi dua langkah',
        'lastLogin' => 'Terakhir masuk',
        'neverLoggedIn' => 'Belum pernah',
        'edit' => 'Ubah',
        'editLabel' => 'Ubah akun {0}',
        'emptyTitle' => 'Belum ada pengguna yang cocok',
        'emptyDescription' => 'Coba ubah kata pencarian atau saringan.',
        'limitReached' => 'Batas akun petugas di paket sekolah Anda sudah tercapai. Nonaktifkan akun yang tidak dipakai, atau hubungi kami untuk menambah batas.',
        'security' => 'Keamanan',
    ],

    'status' => [
        'active' => 'Aktif',
        'inactive' => 'Nonaktif',
        'twoFactorOn' => 'Aktif',
        'twoFactorOff' => 'Belum aktif',
    ],

    'form' => [
        'createDescription' => 'Setelah disimpan, SPMB membuat kata sandi sementara. Berikan kepada orangnya; ia wajib menggantinya saat pertama masuk.',
        'editDescription' => 'Ubah data akun, peran dan akses wawancara.',
        'account' => 'Data akun',
        'roles' => 'Peran',
        'save' => 'Simpan',
        'create' => 'Simpan pengguna',
        'cancel' => 'Batal',
        'ownRoles' => 'Peran akun Anda sendiri hanya bisa diubah oleh pengguna lain.',
    ],

    'temporaryPassword' => [
        'title' => 'Kata sandi sementara untuk {0}',
        'body' => 'Berikan kata sandi ini kepada {0}. Kata sandi ini hanya tampil sekali. Saat pertama masuk, {0} wajib menggantinya.',
        'copy' => 'Salin',
        'copied' => 'Tersalin',
        'done' => 'Sudah saya catat',
    ],

    'actions' => [
        'title' => 'Tindakan akun',
        'statusActive' => 'Akun ini aktif dan bisa masuk.',
        'statusInactive' => 'Akun ini nonaktif dan tidak bisa masuk.',
        'deactivate' => 'Nonaktifkan akun',
        'deactivateTitle' => 'Nonaktifkan akun {0}?',
        'deactivateDescription' => '{0} tidak bisa masuk lagi. Data yang pernah ia kerjakan tetap tersimpan, dan akun bisa diaktifkan lagi kapan saja.',
        'activate' => 'Aktifkan lagi',
        'activateTitle' => 'Aktifkan lagi akun {0}?',
        'activateDescription' => '{0} bisa masuk lagi dengan kata sandi lamanya.',
        'resetPassword' => 'Buat kata sandi baru',
        'resetPasswordTitle' => 'Buat kata sandi baru untuk {0}?',
        'resetPasswordDescription' => 'Kata sandi lama tidak berlaku lagi. Kata sandi baru tampil sekali, dan {0} wajib menggantinya saat masuk.',
        'disableTwoFactor' => 'Matikan verifikasi dua langkah',
        'disableTwoFactorTitle' => 'Matikan verifikasi dua langkah untuk {0}?',
        'disableTwoFactorDescription' => 'Lakukan ini hanya jika {0} kehilangan aplikasi kodenya. Jika perannya wajib memakai verifikasi dua langkah, {0} akan diminta memasangnya lagi saat masuk.',
        'twoFactorOn' => 'Verifikasi dua langkah aktif.',
        'twoFactorOff' => 'Verifikasi dua langkah belum aktif.',
    ],

    'security' => [
        'title' => 'Keamanan',
        'description' => 'Atur cara petugas sekolah masuk ke SPMB.',
        'twoFactorTitle' => 'Verifikasi dua langkah',
        'twoFactorIntro' => 'Pengguna dengan peran yang dipilih wajib memasukkan kode dari aplikasi di ponsel setiap kali masuk. Ini melindungi data pendaftar jika kata sandi bocor.',
        'rolesLabel' => 'Peran yang wajib memakai verifikasi dua langkah',
        'alwaysOn' => 'Selalu wajib',
        'save' => 'Simpan',
        'saved' => 'Pengaturan keamanan sudah disimpan.',
        'supportTitle' => 'Akses dukungan',
        'supportDescription' => 'Di sini nanti Anda bisa mengizinkan tim SPMB membuka data sekolah untuk membantu Anda, dengan batas waktu.',
        'soon' => 'Segera hadir',
    ],
];
