<?php

declare(strict_types=1);

/**
 * "Sekolah" (`/sekolah` on the central hosts): schools on the platform, the provisioning wizard and log (D-203,
 * D-219). Platform Admin screens are Indonesian only and may use technical terms (CLAUDE.md); en/ar fall back to
 * these lines. Server messages use `:name` placeholders; page text uses `{0}` (filled by useT()).
 */
return [
    'title' => 'Sekolah',
    'description' => 'Semua sekolah di portal. Tambahkan sekolah baru, pantau penyiapannya, dan ubah statusnya.',
    'add' => 'Tambah sekolah',
    'createTitle' => 'Tambah sekolah',
    'createDescription' => 'Isi data sekolah. Setelah disimpan, portal menyiapkan database, domain, dan akun Super Admin. Prosesnya bisa dipantau di halaman sekolah.',

    // Flash messages (server).
    'created' => 'Sekolah :name sedang disiapkan. Pantau prosesnya di bawah.',
    'retried' => 'Penyiapan :name diulang dari langkah yang gagal.',
    'retryRefused' => 'Penyiapan hanya bisa diulang kalau ada langkah yang gagal.',
    'suspended' => 'Sekolah :name sudah ditangguhkan.',
    'activated' => 'Sekolah :name sudah aktif lagi.',
    'archived' => 'Sekolah :name sudah diarsipkan.',
    'statusRefused' => 'Status sekolah ini tidak bisa diubah ke sana sekarang.',
    'passwordGone' => 'Kata sandi sementara sudah pernah ditampilkan, jadi tidak bisa dilihat lagi.',

    'status' => [
        'provisioning' => 'Sedang disiapkan',
        'active' => 'Aktif',
        'suspended' => 'Ditangguhkan',
        'archived' => 'Diarsipkan',
    ],

    'fields' => [
        'name' => 'Nama sekolah',
        'slug' => 'Kode sekolah (slug)',
        'preset' => 'Preset',
        'domain' => 'Domain utama',
        'extraDomains' => 'Domain lain (tidak wajib)',
        'adminName' => 'Nama Super Admin',
        'adminEmail' => 'Email Super Admin',
        'plan' => 'Paket',
    ],

    'hints' => [
        'name' => 'Nama lengkap sekolah, seperti yang tampil di halaman depan.',
        'slug' => 'Huruf kecil, angka, dan tanda minus. Dipakai untuk nama database dan alamat halaman ini; tidak bisa diubah nanti.',
        'preset' => 'Pengaturan awal sekolah. Bisa diubah sekolah sendiri nanti.',
        'domain' => 'Contoh: spmb.namasekolah.sch.id. Arahkan DNS domain ini ke portal.',
        'extraDomains' => 'Satu domain per baris.',
        'adminName' => 'Orang di sekolah yang mengatur portal.',
        'adminEmail' => 'Undangan masuk dikirim ke email ini. Kata sandi sementara tidak ikut dikirim.',
        'plan' => 'Tanpa paket, sekolah memakai batas paket dasar. Langganan diatur di tahap penagihan.',
    ],

    'noPreset' => 'Tanpa preset',
    'noPlan' => 'Tanpa paket (batas dasar)',

    'validation' => [
        'nameRequired' => 'Isi nama sekolah.',
        'nameTooLong' => 'Nama sekolah paling panjang 150 huruf.',
        'slugRequired' => 'Isi kode sekolah.',
        'slugFormat' => 'Pakai huruf kecil, angka, dan satu tanda minus di antaranya, paling panjang 40 huruf.',
        'slugTaken' => 'Kode ini sudah dipakai sekolah lain.',
        'slugReserved' => 'Kode ini dipakai portal. Pilih kode lain.',
        'databaseTaken' => 'Database untuk kode ini sudah ada. Pilih kode lain.',
        'presetUnknown' => 'Pilih preset dari daftar.',
        'domainRequired' => 'Isi domain utama.',
        'domainFormat' => 'Periksa lagi penulisan domain :host.',
        'domainCentral' => 'Domain :host adalah domain portal pusat, bukan domain sekolah.',
        'domainTaken' => 'Domain :host sudah dipakai sekolah lain.',
        'domainTwice' => 'Domain :host ditulis dua kali.',
        'adminNameRequired' => 'Isi nama Super Admin.',
        'adminNameTooLong' => 'Nama paling panjang 100 huruf.',
        'adminEmailRequired' => 'Isi email Super Admin.',
        'adminEmailFormat' => 'Periksa lagi penulisan email.',
        'planUnknown' => 'Pilih paket dari daftar.',
    ],

    'wizard' => [
        'label' => 'Langkah menambah sekolah',
        'identity' => 'Identitas',
        'domains' => 'Domain',
        'superAdmin' => 'Super Admin',
        'plan' => 'Paket',
        'next' => 'Lanjut',
        'back' => 'Kembali',
        'submit' => 'Siapkan sekolah',
        'cancel' => 'Batal',
    ],

    'list' => [
        'search' => 'Cari nama, kode, atau domain',
        'status' => 'Status',
        'allStatuses' => 'Semua status',
        'domain' => 'Domain utama',
        'plan' => 'Paket',
        'created' => 'Dibuat',
        'noDomain' => 'Belum ada',
        'noPlan' => 'Dasar',
        'open' => 'Buka',
        'openLabel' => 'Buka sekolah {0}',
        'emptyTitle' => 'Tidak ada sekolah yang cocok',
        'emptyDescription' => 'Coba ubah kata pencarian atau saringan, atau tambahkan sekolah baru.',
    ],

    'show' => [
        'description' => 'Data sekolah, daftar penyiapan, dan log prosesnya.',
        'identity' => 'Data sekolah',
        'slug' => 'Kode',
        'database' => 'Database',
        'plan' => 'Paket',
        'created' => 'Dibuat',
        'domains' => 'Domain',
        'primary' => 'Utama',
        'manageDomains' => 'Kelola domain',
        'domainLink' => 'Kelola domain {0}',
        'domainStatus' => [
            'pending' => 'Belum diperiksa',
            'ok' => 'Berjalan',
            'failed' => 'Bermasalah',
        ],
    ],

    'checklist' => [
        'title' => 'Daftar penyiapan',
        'description' => 'Yang perlu selesai sebelum sekolah bisa memakai portal.',
        'database' => 'Database, struktur tabel, dan peran',
        'preset' => 'Preset',
        'domain' => 'Domain dan DNS',
        'superAdmin' => 'Undangan Super Admin',
        'subscription' => 'Paket dan langganan',
        'state' => [
            'done' => 'Selesai',
            'pending' => 'Belum',
            'failed' => 'Gagal',
        ],
        'detail' => [
            'noPreset' => 'Tanpa preset',
            'dnsPending' => 'Menunggu pemeriksaan DNS',
            'dnsFailed' => 'Ada domain yang bermasalah',
            'dnsOk' => 'Semua domain berjalan',
            'noDomain' => 'Belum ada domain',
            'invited' => 'Undangan terkirim ke {0}',
            'noAdmin' => 'Belum ada Super Admin',
            'defaultPlan' => 'Batas paket dasar; langganan diatur di tahap penagihan',
            'plan' => 'Paket {0}; langganan diatur di tahap penagihan',
        ],
    ],

    'log' => [
        'title' => 'Log penyiapan',
        'description' => 'Diperbarui otomatis selama proses berjalan.',
        'startedBy' => 'Dimulai oleh {0}',
        'console' => 'Dimulai dari konsol server',
        'retry' => 'Ulangi dari langkah yang gagal',
        'retryTitle' => 'Ulangi penyiapan?',
        'retryDescription' => 'Langkah yang gagal dijalankan lagi dari awal. Langkah yang sudah selesai tidak diulang.',
        'run' => [
            'pending' => 'Menunggu antrean',
            'running' => 'Sedang berjalan',
            'failed' => 'Berhenti karena ada langkah yang gagal',
            'done' => 'Selesai',
        ],
        'step' => [
            'pending' => 'Menunggu',
            'running' => 'Berjalan',
            'failed' => 'Gagal',
            'done' => 'Selesai',
        ],
    ],

    'password' => [
        'title' => 'Kata sandi sementara Super Admin',
        'body' => 'Kata sandi ini hanya bisa dilihat sekali, oleh Anda yang memulai penyiapan. Berikan langsung kepada {0}; email undangan tidak memuatnya.',
        'reveal' => 'Tampilkan kata sandi',
        'revealTitle' => 'Tampilkan kata sandi sementara?',
        'revealDescription' => 'Setelah ditampilkan, kata sandi dihapus dari portal dan tidak bisa dilihat lagi. Siapkan tempat mencatatnya.',
        'shownTitle' => 'Kata sandi sementara untuk {0}',
        'shownBody' => 'Catat sekarang. Setelah halaman ini ditutup, kata sandi tidak bisa dilihat lagi. {0} wajib menggantinya saat pertama masuk.',
        'copy' => 'Salin',
        'copied' => 'Tersalin',
        'done' => 'Sudah saya catat',
        'revealed' => 'Kata sandi sementara sudah ditampilkan.',
    ],

    'actions' => [
        'title' => 'Status sekolah',
        'suspend' => 'Tangguhkan',
        'suspendTitle' => 'Tangguhkan {0}?',
        'suspendDescription' => 'Sekolah ditandai ditangguhkan. Data sekolah tetap aman dan bisa diaktifkan lagi kapan saja.',
        'activate' => 'Aktifkan lagi',
        'activateTitle' => 'Aktifkan {0} lagi?',
        'activateDescription' => 'Sekolah kembali aktif.',
        'archive' => 'Arsipkan',
        'archiveTitle' => 'Arsipkan {0}?',
        'archiveDescription' => 'Sekolah ditandai diarsipkan, misalnya karena berhenti berlangganan. Data tidak dihapus dan sekolah bisa diaktifkan lagi.',
        'provisioning' => 'Status bisa diubah setelah penyiapan selesai.',
    ],
];
