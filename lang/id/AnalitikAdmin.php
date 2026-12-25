<?php

declare(strict_types=1);

/**
 * Pengunjung situs for staff: visitor numbers and the footer counter switch (stage R16, D-106, D-265). Friendly, plain
 * Indonesian; see the spmb-copy skill. The English and Arabic files mirror these keys.
 */
return [
    'title' => 'Pengunjung situs',
    'description' => 'Berapa orang membuka website sekolah setiap hari, halaman yang paling sering dibuka, dan dari mana mereka datang.',
    'range' => [
        'label' => 'Rentang waktu',
        'days' => '{0} hari',
        'year' => 'Tahun ini',
        'yearHint' => '"Tahun ini" dihitung sejak 1 Januari.',
        'from' => 'Dari tanggal',
        'until' => 'Sampai tanggal',
        'apply' => 'Tampilkan',
        'custom' => 'Pilih tanggal sendiri',
        'showing' => 'Menampilkan {0} sampai {1} ({2} hari).',
        'errors' => [
            'dates' => 'Isi kedua tanggal dengan benar. Untuk sementara, yang tampil adalah 30 hari terakhir.',
            'future' => 'Tanggal akhir paling lambat hari ini. Untuk sementara, yang tampil adalah 30 hari terakhir.',
            'order' => 'Tanggal awal harus sebelum atau sama dengan tanggal akhir. Untuk sementara, yang tampil adalah 30 hari terakhir.',
            'long' => 'Rentang paling lama satu tahun. Untuk sementara, yang tampil adalah 30 hari terakhir.',
        ],
    ],
    'tiles' => [
        'label' => 'Ringkasan',
        'visitorsToday' => 'Pengunjung hari ini',
        'viewsToday' => 'Halaman dibuka hari ini',
        'visitors' => 'Pengunjung',
        'views' => 'Halaman dibuka',
        'inRange' => 'Jumlah {0} hari yang dipilih',
        'up' => 'Naik {0} dibanding {1} hari sebelumnya',
        'down' => 'Turun {0} dibanding {1} hari sebelumnya',
        'same' => 'Sama dengan {0} hari sebelumnya',
    ],
    'chart' => [
        'title' => 'Pengunjung per hari',
        'intro' => 'Satu orang dihitung satu kali setiap hari, walaupun membuka banyak halaman.',
        'date' => 'Tanggal',
        'visitors' => 'Pengunjung',
        'views' => 'Halaman dibuka',
        'summary' => 'Grafik {0} hari: {1} pengunjung dan {2} halaman dibuka. Hari paling ramai {3} dengan {4} pengunjung.',
        'showTable' => 'Lihat sebagai tabel',
        'hideTable' => 'Sembunyikan tabel',
        'tableLabel' => 'Tabel pengunjung per hari',
    ],
    'sections' => [
        'page' => [
            'title' => 'Halaman yang paling sering dibuka',
            'intro' => 'Halaman dalam semua bahasa dihitung bersama.',
            'header' => 'Halaman',
            'count' => 'Dibuka',
        ],
        'referrer' => [
            'title' => 'Dari mana pengunjung datang',
            'intro' => '"Langsung" berarti mengetik alamat, membuka tautan dari aplikasi pesan, atau asalnya tidak diketahui.',
            'header' => 'Asal',
            'count' => 'Kunjungan',
        ],
        'device' => [
            'title' => 'Perangkat',
            'intro' => 'Alat yang dipakai saat membuka halaman.',
            'header' => 'Perangkat',
            'count' => 'Dibuka',
        ],
        'language' => [
            'title' => 'Bahasa',
            'intro' => 'Bahasa halaman yang dibuka.',
            'header' => 'Bahasa',
            'count' => 'Dibuka',
        ],
    ],
    'breakdown' => [
        'summary' => '{0}. Terbanyak: {1} ({2}).',
        'none' => 'Belum ada data di rentang ini.',
    ],
    'direct' => 'Langsung',
    'other' => 'Lainnya',
    'otherPages' => 'Halaman lain',
    'devices' => [
        'mobile' => 'HP',
        'tablet' => 'Tablet',
        'desktop' => 'Komputer',
    ],
    'languages' => [
        'id' => 'Indonesia',
        'en' => 'Inggris',
        'ar' => 'Arab',
    ],
    'pages' => [
        'home' => 'Beranda',
        'requirements' => 'Persyaratan',
        'schedule' => 'Jadwal',
        'questions' => 'Tanya jawab',
        'guide' => 'Panduan pendaftaran',
        'form' => 'Formulir pendaftaran',
        'formDone' => 'Pendaftaran selesai',
        'privateLink' => 'Tautan pribadi pendaftar',
        'status' => 'Cek status',
        'statusData' => 'Cek status: data pendaftar',
        'statusEdit' => 'Cek status: ubah data',
        'statusCard' => 'Cek status: kartu pendaftaran',
        'cardCheck' => 'Periksa kartu pendaftaran',
        'announcements' => 'Pengumuman',
        'announcement' => 'Pengumuman: halaman baca',
    ],
    'how' => [
        'title' => 'Cara menghitung',
        'sum' => 'Jumlah pengunjung untuk beberapa hari adalah jumlah pengunjung setiap harinya. Orang yang datang di tiga hari berbeda dihitung tiga kali.',
        'today' => 'Angka hari ini masih bertambah dan diperbarui setiap beberapa menit.',
        'excluded' => 'Petugas yang sedang masuk, mesin pencari, dan program otomatis tidak dihitung.',
        'privacy' => 'Tidak ada data pribadi pengunjung yang disimpan.',
    ],
    'empty' => [
        'title' => 'Belum ada pengunjung',
        'description' => 'Angka akan muncul setelah ada orang yang membuka website sekolah. Kunjungan petugas yang sedang masuk tidak dihitung.',
    ],
    'emptyRange' => [
        'title' => 'Belum ada pengunjung di rentang ini',
        'description' => 'Coba pilih rentang waktu yang lebih panjang.',
    ],
    'settings' => [
        'title' => 'Penghitung di website',
        'intro' => 'Atur apakah jumlah pengunjung terlihat oleh umum.',
        'footer' => 'Tampilkan jumlah pengunjung di bagian bawah website',
        'footerHelp' => 'Pengunjung hari ini, bulan ini, dan sejak awal tampil kecil di bagian paling bawah setiap halaman website. Halaman ini tetap menghitung walaupun pilihan ini dimatikan.',
        'save' => 'Simpan pengaturan',
        'saved' => 'Pengaturan penghitung pengunjung berhasil disimpan.',
    ],
];
