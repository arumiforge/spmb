<?php

declare(strict_types=1);

/*
 * Staff registration page (R13, D-251). Lines used by PHP take `:name`; lines under `ui` are read by the page and
 * take `{name}`.
 */
return [
    'page' => [
        'list' => 'Data Pendaftar',
        'description' => 'Nomor pendaftaran :number',
    ],
    'data' => [
        'staffSection' => 'Diisi panitia',
        'yes' => 'Ya',
        'no' => 'Tidak',
        'school' => ':name (NPSN :npsn)',
    ],
    'history' => [
        'areas' => [
            'status' => 'Status pendaftaran',
            'class' => 'Pindah kelas',
            'wave' => 'Pindah gelombang',
            'deleted' => 'Pendaftaran dihapus',
            'data_student' => 'Data murid diubah',
            'data_guardians' => 'Data orang tua atau wali diubah',
            'data_contact' => 'Kontak diubah',
            'data_origin_school' => 'Sekolah asal diubah',
            'data_custom' => 'Data tambahan diubah',
            'document_status' => 'Kelengkapan berkas',
        ],
        'document' => 'Berkas :name',
    ],
    'duplicates' => [
        'match' => [
            'nik' => 'NIK yang sama',
            'nisn' => 'NISN yang sama',
            'name_birth_date' => 'nama dan tanggal lahir yang sama',
        ],
    ],
    'errors' => [
        'cancelled' => 'Pendaftaran ini sudah dibatalkan. Pulihkan dulu sebelum mengubah datanya.',
        'alreadyCancelled' => 'Pendaftaran ini sudah dibatalkan.',
        'notCancelled' => 'Pendaftaran ini tidak sedang dibatalkan.',
        'class' => 'Pilih kelas yang masih dibuka.',
        'wave' => 'Pilih gelombang yang masih dibuka di tahun ajaran ini.',
        'reasonRequired' => 'Tulis alasan perubahannya dulu.',
        'reasonShort' => 'Alasannya terlalu pendek. Tulis paling sedikit 5 huruf.',
        'reasonLong' => 'Alasannya terlalu panjang. Paling banyak 500 huruf.',
    ],
    'warnings' => [
        'waveOverQuota' => 'Gelombang ini sudah melewati kuota.',
        'classOverQuota' => 'Kelas ini sudah melewati kuota.',
    ],
    'flash' => [
        'saved' => 'Perubahan data sudah disimpan.',
        'unchanged' => 'Tidak ada yang berubah.',
        'moved' => 'Kelas atau gelombang sudah diganti.',
        'cancelled' => 'Pendaftaran sudah dibatalkan.',
        'restored' => 'Pendaftaran sudah dipulihkan.',
        'deleted' => 'Pendaftaran :name sudah dihapus.',
    ],
    'ui' => [
        'tabs' => [
            'label' => 'Bagian data pendaftar',
            'data' => 'Data',
            'documents' => 'Berkas',
            'history' => 'Riwayat',
        ],
        'summary' => [
            'number' => 'Nomor pendaftaran',
            'status' => 'Status',
            'wave' => 'Gelombang',
            'classType' => 'Kelas',
            'academicYear' => 'Tahun ajaran',
            'channel' => 'Cara daftar',
            'registeredAt' => 'Tanggal daftar',
        ],
        'actions' => [
            'edit' => 'Ubah data',
            'placement' => 'Ganti kelas atau gelombang',
            'testSchedule' => 'Jadwal tes',
            'cardPrint' => 'Cetak kartu',
            'cardRenew' => 'Buat kartu baru',
            'cancel' => 'Batalkan pendaftaran',
            'restore' => 'Pulihkan pendaftaran',
            'delete' => 'Hapus pendaftaran',
            'more' => 'Tindakan lain',
        ],
        'cardRenew' => [
            'title' => 'Buat kartu baru untuk {name}?',
            'description' => 'Kartu lama tidak berlaku lagi, termasuk yang sudah dicetak. Pakai ini jika kartu hilang atau dipakai orang lain, lalu cetak kartu yang baru.',
            'confirm' => 'Ya, buat kartu baru',
        ],
        'data' => [
            'empty' => 'Belum diisi',
            'nothing' => 'Belum ada data yang bisa ditampilkan.',
        ],
        'edit' => [
            'title' => 'Ubah data pendaftar',
            'description' => 'Ubah yang perlu saja. Nomor pendaftaran tidak ikut berubah.',
            'save' => 'Simpan perubahan',
            'cancel' => 'Batal',
            'cancelledNote' => 'Pendaftaran ini sudah dibatalkan. Pulihkan dulu kalau datanya mau diubah.',
            'reasonTitle' => 'Kenapa datanya diubah?',
            'reasonBody' => 'Tulis alasannya singkat saja. Alasan ini disimpan di riwayat pendaftar.',
            'fixErrors' => 'Ada isian yang perlu diperbaiki. Cek tulisan merah di bawah.',
        ],
        'placement' => [
            'title' => 'Ganti kelas atau gelombang',
            'description' => 'Nomor pendaftaran tetap sama. Gelombang yang kuotanya penuh tidak bisa dipilih.',
            'classType' => 'Kelas',
            'wave' => 'Gelombang',
            'full' => '{name} (penuh)',
            'save' => 'Simpan',
        ],
        'reason' => [
            'label' => 'Alasan',
            'hint' => 'Alasan ini disimpan di riwayat pendaftaran.',
            'placeholder' => 'Contoh: orang tua meminta perbaikan nama sesuai akta kelahiran.',
            'cancelButton' => 'Batal',
        ],
        'cancel' => [
            'title' => 'Batalkan pendaftaran {name}?',
            'description' => 'Pendaftaran tidak dihapus dan bisa dipulihkan lagi nanti. Selama dibatalkan, pendaftaran ini tidak dihitung dalam kuota.',
            'confirm' => 'Ya, batalkan',
        ],
        'restore' => [
            'title' => 'Pulihkan pendaftaran {name}?',
            'description' => 'Pendaftaran kembali aktif dengan status sebelumnya, kalau kuota gelombangnya masih ada.',
            'confirm' => 'Pulihkan',
        ],
        'delete' => [
            'title' => 'Hapus pendaftaran {name}?',
            'description' => 'Pendaftaran hilang dari daftar. Hapus hanya kalau pendaftaran ini memang salah atau dobel.',
            'confirm' => 'Ya, hapus',
        ],
        'documents' => [
            'emptyTitle' => 'Berkas belum bisa ditampilkan',
            'emptyBody' => 'Berkas pendaftar akan muncul di sini.',
        ],
        'history' => [
            'emptyTitle' => 'Belum ada riwayat',
            'emptyBody' => 'Setiap perubahan pada pendaftaran ini akan dicatat di sini.',
            'change' => '{from} → {to}',
            'reason' => 'Alasan: {reason}',
            'note' => 'Catatan: {reason}',
            'by' => 'Oleh {name}, {at}',
            'at' => '{at}',
            'system' => 'sistem',
        ],
        'duplicates' => [
            'title' => 'Mungkin pendaftar yang sama',
            'body' => 'Ada pendaftaran lain di tahun ajaran ini dengan {matches}. Coba periksa dulu:',
        ],
    ],
];
