<?php

declare(strict_types=1);

/**
 * R9 billing (D-230): "Paket" (`/paket` on the central hosts), the plans schools subscribe to and their limits.
 * Platform Admin screens are Indonesian only and may use technical terms (CLAUDE.md); en/ar fall back to these lines.
 * Server messages use `:name` placeholders; page text uses `{0}` (filled by useT()).
 */
return [
    'title' => 'Paket langganan',
    'description' => 'Paket langganan sekolah: harga, periode, dan batas pemakaian. Paket yang dipensiunkan tetap berlaku untuk sekolah yang sudah memakainya.',
    'add' => 'Tambah paket',
    'createTitle' => 'Tambah paket',
    'createDescription' => 'Isi harga, periode, dan batas pemakaian paket baru.',
    'editTitle' => 'Ubah paket :name',
    'editDescription' => 'Perubahan batas langsung berlaku untuk semua sekolah yang memakai paket ini.',

    // Flash messages (server).
    'created' => 'Paket :name sudah ditambahkan.',
    'updated' => 'Paket :name sudah disimpan.',
    'retired' => 'Paket :name sudah dipensiunkan. Sekolah yang sudah memakainya tidak terpengaruh.',
    'restored' => 'Paket :name bisa dipilih lagi.',

    'status' => [
        'active' => 'Bisa dipilih',
        'retired' => 'Dipensiunkan',
    ],

    'period' => [
        'monthly' => 'Per bulan',
        'yearly' => 'Per tahun',
        'academic_year' => 'Per tahun ajaran',
    ],

    'list' => [
        'code' => 'Kode',
        'name' => 'Nama',
        'price' => 'Harga',
        'period' => 'Periode',
        'schools' => 'Sekolah',
        'schoolsCount' => '{0} sekolah',
        'status' => 'Status',
        'edit' => 'Ubah',
        'editLabel' => 'Ubah paket {0}',
        'emptyTitle' => 'Belum ada paket',
        'emptyDescription' => 'Tanpa paket, setiap sekolah memakai batas paket dasar. Tambahkan paket pertama.',
    ],

    'form' => [
        'identity' => 'Data paket',
        'limits' => 'Batas pemakaian',
        'limitsDescription' => 'Kosongkan angka untuk tanpa batas. Batas baru langsung berlaku untuk sekolah yang memakai paket ini.',
        'create' => 'Simpan paket',
        'save' => 'Simpan perubahan',
        'cancel' => 'Batal',
        'unlimited' => 'Kosong = tanpa batas. Bawaan: {0}',
        'unlimitedDefault' => 'Kosong = tanpa batas (bawaan).',
    ],

    'fields' => [
        'code' => 'Kode paket',
        'name' => 'Nama paket',
        'description' => 'Keterangan (tidak wajib)',
        'price' => 'Harga (Rp)',
        'period' => 'Periode',
        'sortOrder' => 'Urutan',
    ],

    'hints' => [
        'code' => 'Huruf kecil, angka, dan tanda minus. Dipakai di nomor tagihan dan log.',
        'description' => 'Tampil di halaman langganan sekolah.',
        'price' => 'Harga satu periode, tanpa titik. Contoh: 1500000.',
        'sortOrder' => 'Paket dengan angka kecil tampil lebih dulu.',
    ],

    'limits' => [
        'modules' => 'Modul yang boleh dipakai',
        'applicants_per_year' => 'Pendaftar per tahun ajaran',
        'staff_accounts' => 'Akun petugas aktif',
        'whatsapp_per_month' => 'Pesan WhatsApp per bulan',
        'storage_mb' => 'Ruang berkas (MB)',
        'pdf_engines' => 'Mesin PDF',
        'ai_answers_per_day' => 'Jawaban asisten per hari',
        'domains' => 'Domain sekolah',
        'languages' => 'Bahasa halaman umum',
        'support_access' => 'Akses dukungan boleh diberikan',
        'all' => 'Semua (termasuk yang ditambahkan nanti)',
    ],

    'actions' => [
        'retire' => 'Pensiunkan',
        'retireTitle' => 'Pensiunkan paket {0}?',
        'retireDescription' => 'Paket tidak bisa dipilih untuk sekolah baru atau pergantian paket. Sekolah yang sudah memakainya tetap memakainya.',
        'restore' => 'Pakai lagi',
        'restoreTitle' => 'Pakai lagi paket {0}?',
        'restoreDescription' => 'Paket bisa dipilih lagi untuk sekolah baru dan pergantian paket.',
    ],

    'validation' => [
        'codeRequired' => 'Isi kode paket.',
        'codeFormat' => 'Pakai huruf kecil, angka, dan tanda minus, paling panjang 40 huruf.',
        'codeTaken' => 'Kode ini sudah dipakai paket lain.',
        'nameRequired' => 'Isi nama paket.',
        'nameTooLong' => 'Nama paket paling panjang 100 huruf.',
        'descriptionTooLong' => 'Keterangan paling panjang 1000 huruf.',
        'priceRequired' => 'Isi harga paket.',
        'priceFormat' => 'Tulis harga sebagai angka bulat tanpa titik, paling besar 999999999999.',
        'periodUnknown' => 'Pilih periode dari daftar.',
        'sortOrderFormat' => 'Urutan berupa angka 0 sampai 9999.',
        'limitNumber' => 'Tulis angka bulat 0 atau lebih, atau kosongkan untuk tanpa batas.',
        'limitChoice' => 'Pilih dari daftar.',
        'limitListEmpty' => 'Pilih paling sedikit satu, atau centang "Semua".',
    ],
];
