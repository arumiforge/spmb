<?php

declare(strict_types=1);

/*
 * "Komponen Nilai" (R15b, D-123, D-155): what the school scores on the placement test. Lines the server fills take
 * `:name`, lines under `ui` take `{name}`. The messages of the rules are in Nilai.
 */
return [
    'title' => 'Komponen Nilai',
    'description' => 'Atur apa saja yang dinilai pada tes penempatan, untuk setiap tahun ajaran.',
    'added' => 'Komponen :name sudah ditambahkan.',
    'saved' => 'Komponen :name sudah disimpan.',
    'activated' => 'Komponen :name dipakai lagi di lembar nilai.',
    'deactivated' => 'Komponen :name tidak dipakai lagi di lembar nilai.',
    'deleted' => 'Komponen :name sudah dihapus.',
    'reordered' => 'Urutan komponen sudah disimpan.',

    'ui' => [
        'year' => 'Tahun ajaran',
        'yearCurrent' => '{name} (tahun berjalan)',
        'orderHelp' => 'Urutannya sama dengan urutan kolom di lembar nilai. Seret atau pakai tombol panah untuk mengubahnya.',
        'listLabel' => 'Daftar komponen nilai',
        'add' => 'Tambah komponen',
        'emptyTitle' => 'Belum ada komponen nilai',
        'emptyText' => 'Tambahkan komponen pertama, misalnya Akademik atau Baca tulis. Setelah itu nilai tes bisa diisi.',
        'noYearTitle' => 'Belum ada tahun ajaran',
        'noYearText' => 'Komponen nilai diatur per tahun ajaran. Buat tahun ajaran dulu di menu Tahun ajaran, lalu kembali ke sini.',
        'active' => 'Dipakai',
        'inactive' => 'Tidak dipakai',
        'used' => 'Sudah ada nilai',
        'code' => 'Kode',
        'kind' => 'Bentuk nilai',
        'kinds' => ['score' => 'Angka', 'grade' => 'Pilihan'],
        'values' => 'Nilai yang bisa diisi',
        'range' => '{min} sampai {max}',
        'weight' => 'Bobot',
        'noWeight' => 'Tidak dihitung',
        'edit' => 'Ubah',
        'activate' => 'Pakai lagi',
        'deactivate' => 'Jangan dipakai',
        'delete' => 'Hapus',
        'usedHelp' => 'Tidak bisa dihapus karena sudah ada nilai.',
        'deleteTitle' => 'Hapus komponen {name}?',
        'deleteText' => 'Komponen ini belum punya nilai, jadi aman dihapus. Komponen yang sudah dihapus tidak bisa dikembalikan.',
        'cancel' => 'Batal',
        'save' => 'Simpan',

        'form' => [
            'addTitle' => 'Tambah komponen nilai',
            'editTitle' => 'Ubah komponen {name}',
            'intro' => 'Setiap komponen menjadi satu kolom di lembar nilai.',
            'usedNote' => 'Komponen ini sudah punya nilai, jadi bentuk dan nilai yang bisa diisi tetap: {rule}. Buat komponen baru bila perlu aturan lain.',
            'name' => 'Nama komponen',
            'nameHelp' => 'Menjadi judul kolom di lembar nilai. Contoh: Akademik.',
            'code' => 'Kode',
            'codeHelp' => 'Terisi sendiri dari nama. Hanya huruf kecil, angka, dan tanda hubung.',
            'kindScore' => 'Angka',
            'kindScoreHelp' => 'Petugas mengetik angka, misalnya 0 sampai 100.',
            'kindGrade' => 'Pilihan',
            'kindGradeHelp' => 'Petugas memilih salah satu, misalnya A, B, atau C.',
            'min' => 'Nilai terendah',
            'max' => 'Nilai tertinggi',
            'weight' => 'Bobot (tidak wajib)',
            'weightHelp' => 'Isi bila komponen ini ikut dihitung di nilai rata-rata. Bobot 2 dihitung dua kali lebih besar daripada bobot 1.',
            'options' => 'Pilihan nilai',
            'optionsHelp' => 'Tulis {min} sampai {max} pilihan dan pisahkan dengan koma, misalnya A, B, C. Setiap pilihan paling banyak {length} huruf.',
        ],
    ],
];
