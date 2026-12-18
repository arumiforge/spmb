<?php

declare(strict_types=1);

/**
 * Referensi: the school's own list of origin schools (staff page `/admin/referensi/sekolah`). English keys,
 * friendly Indonesian values (spmb-copy); en/ar carry the same keys.
 */
return [
    'title' => 'Sekolah asal',
    'intro' => 'Sekolah asal tambahan yang bisa dipilih calon murid saat mendaftar, di luar daftar SD dan MI nasional.',
    'crumb' => 'Sekolah asal',

    // List
    'add' => 'Tambah sekolah',
    'search' => 'Cari nama sekolah atau NPSN',
    'tableLabel' => 'Daftar sekolah asal',
    'levelFilter' => 'Jenjang',
    'statusFilter' => 'Status',
    'active' => 'Aktif',
    'inactive' => 'Nonaktif',
    'colName' => 'Nama sekolah',
    'colNpsn' => 'NPSN',
    'colLevel' => 'Jenjang',
    'colPlace' => 'Wilayah',
    'colStatus' => 'Status',
    'colActions' => 'Pilihan',
    'noNpsn' => 'Tanpa NPSN',
    'districtShort' => 'Kec. {0}',
    'edit' => 'Ubah',
    'editFor' => 'Ubah {0}',
    'emptyTitle' => 'Belum ada sekolah tambahan',
    'emptyText' => 'Tambahkan sekolah yang belum ada di daftar nasional, misalnya SDLB atau Paket A.',

    // Form
    'addTitle' => 'Tambah sekolah asal',
    'editTitle' => 'Ubah sekolah asal',
    'formIntro' => 'Periksa dulu apakah sekolahnya sudah ada di daftar nasional. Sekolah di daftar nasional tidak perlu ditambahkan.',
    'field' => [
        'name' => 'Nama sekolah',
        'npsn' => 'NPSN',
        'level' => 'Jenjang',
        'status' => 'Status sekolah',
        'province' => 'Provinsi',
        'regency' => 'Kabupaten/Kota',
        'district' => 'Kecamatan',
        'village' => 'Desa/Kelurahan',
    ],
    'nameHelp' => 'Tulis lengkap, misalnya SD Negeri 1 Sukamaju.',
    'npsnHelp' => 'Nomor Pokok Sekolah Nasional, 8 angka. Kosongkan jika tidak tahu.',
    'villageHelp' => 'Boleh dikosongkan.',
    'statusUnknown' => 'Belum diketahui',
    'choose' => [
        'province' => 'Pilih provinsi',
        'regency' => 'Pilih kabupaten/kota',
        'district' => 'Pilih kecamatan',
        'village' => 'Pilih desa/kelurahan',
    ],
    'chooseFirst' => [
        'regency' => 'Pilih provinsi dulu',
        'district' => 'Pilih kabupaten/kota dulu',
        'village' => 'Pilih kecamatan dulu',
    ],
    'regionLoading' => 'Memuat daftar wilayah…',
    'regionFailed' => 'Daftar wilayah belum bisa dimuat. Periksa koneksi internet lalu coba lagi.',
    'regionRetry' => 'Coba lagi',
    'save' => 'Simpan sekolah',
    'cancel' => 'Batal',

    // Status
    'deactivate' => 'Nonaktifkan',
    'activate' => 'Aktifkan lagi',
    'deactivateAsk' => 'Nonaktifkan {0}?',
    'deactivateText' => 'Sekolah ini tidak bisa dipilih lagi saat mendaftar. Data pendaftar yang sudah memilihnya tetap aman.',
    'activateAsk' => 'Aktifkan lagi {0}?',
    'activateText' => 'Sekolah ini bisa dipilih lagi oleh calon murid saat mendaftar.',

    // Results (flash messages)
    'created' => 'Sekolah {0} berhasil ditambahkan.',
    'updated' => 'Data sekolah {0} berhasil disimpan.',
    'deactivated' => '{0} dinonaktifkan dan tidak muncul lagi di pilihan pendaftaran.',
    'activated' => '{0} aktif lagi dan bisa dipilih saat mendaftar.',

    // Refusals and checks
    'npsnInReference' => 'NPSN ini sudah ada di daftar nasional ({0}). Sekolah itu sudah bisa dipilih calon murid, jadi tidak perlu ditambahkan.',
    'npsnTaken' => 'NPSN ini sudah dipakai {0} di daftar sekolah Anda.',
    'duplicate' => 'Sekolah dengan nama ini sudah ada di Kecamatan {0}. Periksa daftar, atau ubah sekolah yang sudah ada.',
    'validation' => [
        'nameRequired' => 'Nama sekolah wajib diisi.',
        'nameMax' => 'Nama sekolah terlalu panjang (paling banyak 200 huruf).',
        'npsnFormat' => 'NPSN harus 8 angka.',
        'levelRequired' => 'Pilih jenjang sekolah.',
        'levelInvalid' => 'Pilih jenjang dari daftar.',
        'statusInvalid' => 'Pilih status sekolah dari daftar.',
        'provinceRequired' => 'Pilih provinsi.',
        'regencyRequired' => 'Pilih kabupaten/kota.',
        'districtRequired' => 'Pilih kecamatan.',
        'regionInvalid' => 'Pilihan ini tidak ada di daftar wilayah. Pilih ulang dari daftar.',
    ],
];
