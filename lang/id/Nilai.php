<?php

declare(strict_types=1);

/*
 * Test scores (R15b, D-123, D-155): the messages of App\Modules\Tes\Scores (ScoreEntry, ScoreApproval,
 * ScoreComponents). Lines take `:name`. The texts of the pages are in NilaiKomponen, NilaiIsi and NilaiPersetujuan.
 */
return [
    'errors' => [
        'sheet' => 'Isian nilai tidak terbaca. Muat ulang halaman ini lalu coba lagi.',
        'nothing' => 'Belum ada nilai yang diisi atau diubah.',
        'gone' => 'Pendaftaran ini sudah dibatalkan atau dihapus, jadi nilainya tidak bisa diubah.',
        'notSeated' => 'Peserta ini tidak lagi terdaftar di sesi ini. Muat ulang halaman ini lalu coba lagi.',
        'notPresent' => 'Peserta ini belum dicatat hadir, jadi nilainya belum bisa diisi.',
        'component' => 'Komponen nilai ini sedang tidak dipakai. Muat ulang halaman ini lalu coba lagi.',
        'score' => 'Isi angka :min sampai :max, paling banyak 2 angka di belakang koma.',
        'grade' => 'Pilih salah satu: :options.',
        'locked' => 'Nilai ini sudah disetujui, jadi tidak bisa diubah di sini. Minta Admin Sekolah membukanya.',
        'note' => 'Catatan terlalu panjang. Tulis paling banyak :max huruf.',
        'noteLocked' => 'Catatan tidak bisa diubah karena sebagian nilai peserta ini sudah disetujui.',
        'noteNeedsScore' => 'Isi paling sedikit satu nilai sebelum menulis catatan.',
        'nothingChosen' => 'Pilih dulu paling sedikit satu nilai.',
        'notFound' => 'Sebagian nilai tidak ditemukan. Muat ulang halaman ini lalu coba lagi.',
        'notDraft' => 'Nilai :component milik :name sudah disetujui sebelumnya. Muat ulang halaman ini lalu coba lagi.',
        'inactive' => 'Komponen :component sedang tidak dipakai, jadi nilai milik :name tidak bisa disetujui.',
        'noValue' => 'Nilai :component milik :name masih kosong, jadi belum bisa disetujui.',
        'notApproved' => 'Nilai :component milik :name belum disetujui atau sudah diumumkan. Muat ulang halaman ini lalu coba lagi.',
        'inactivePublish' => 'Komponen :component sedang tidak dipakai, jadi nilai milik :name tidak bisa diumumkan.',
        'notReopenable' => 'Nilai :component milik :name masih draf, jadi tidak perlu dibuka lagi.',
        'reason' => 'Tulis alasannya, :min sampai :max huruf.',
    ],
    'components' => [
        'name' => 'Isi nama komponen, paling banyak :max huruf.',
        'code' => 'Isi kode dengan huruf kecil, angka, dan tanda hubung, paling banyak :max huruf. Contoh: baca-tulis.',
        'codeTaken' => 'Kode ini sudah dipakai komponen lain di tahun ajaran yang sama. Gunakan kode lain.',
        'kind' => 'Pilih bentuk nilainya: angka atau pilihan.',
        'range' => 'Isi angka dengan paling banyak 2 angka di belakang koma. Contoh: 0 atau 100.',
        'rangeOrder' => 'Nilai tertinggi harus lebih besar daripada nilai terendah.',
        'weight' => 'Isi bobot dengan angka lebih dari 0 sampai 999,99, atau kosongkan.',
        'options' => 'Isi :min sampai :max pilihan yang berbeda, masing-masing paling banyak :length huruf. Contoh: A, B, C.',
        'inUse' => 'Komponen ini sudah punya nilai, jadi bentuk, rentang, dan pilihannya tidak bisa diubah. Buat komponen baru bila perlu.',
        'deleteInUse' => 'Komponen :name sudah punya nilai, jadi tidak bisa dihapus. Matikan saja bila tidak dipakai lagi.',
        'order' => 'Daftar komponen baru saja berubah. Muat ulang halaman ini lalu atur urutannya lagi.',
    ],
];
