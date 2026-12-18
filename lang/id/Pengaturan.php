<?php

declare(strict_types=1);

/**
 * Pengaturan: words shared by every settings page (D-224). Each area has its own file (PengaturanSekolah,
 * PengaturanPendaftaran, PengaturanSistem) and the dashboard's setup checklist has PengaturanChecklist; English keys,
 * friendly values (spmb-copy); id, en and ar carry the same keys.
 */
return [
    'crumb' => 'Pengaturan',
    'save' => 'Simpan',
    'saved' => 'Perubahan sudah disimpan.',

    // Shared settings components (app/Modules/Pengaturan/components).
    'readOnly' => 'Diatur oleh server, jadi tidak bisa diubah di sini.',
    'invalid' => 'Belum berhasil disimpan. Periksa isian yang ditandai.',
    'unsaved' => 'Ada perubahan yang belum disimpan.',
    'image' => [
        'required' => 'Pilih gambar dulu.',
        'type' => 'Gambar harus berupa PNG, JPG, atau WebP.',
        'size' => 'Ukuran gambar paling besar :size MB.',
        'saved' => 'Gambar sudah disimpan.',
        'removed' => 'Gambar sudah dihapus.',
        'empty' => 'Belum ada gambar',
        'hint' => 'PNG, JPG, atau WebP, paling besar {size} MB.',
        'upload' => 'Unggah gambar',
        'replace' => 'Ganti gambar',
        'remove' => 'Hapus',
        'removeTitle' => 'Hapus gambar ini?',
        'removeBody' => 'Gambar akan hilang dari semua halaman. Anda bisa mengunggahnya lagi kapan saja.',
        'uploading' => 'Mengunggah…',
    ],
    'secret' => [
        'filled' => 'Sudah diisi',
        'empty' => 'Belum diisi',
        'replace' => 'Ganti',
        'clear' => 'Kosongkan',
        'cancel' => 'Batal',
        'willClear' => 'Akan dikosongkan saat Anda menyimpan.',
        'placeholder' => 'Tulis nilai baru',
        'hidden' => 'Nilainya disembunyikan demi keamanan.',
    ],
    'color' => [
        'pick' => 'Pilih warna',
        'contrastGood' => 'Tulisan putih mudah dibaca di atas warna ini.',
        'contrastLow' => 'Tulisan putih sulit dibaca di atas warna ini. Coba warna yang lebih gelap.',
        'preview' => 'Contoh tombol',
    ],
    'translation' => [
        'id' => 'Bahasa Indonesia',
        'en' => 'Bahasa Inggris',
        'ar' => 'Bahasa Arab',
        'optional' => 'tidak wajib',
    ],
];
