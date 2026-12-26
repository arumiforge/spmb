<?php

declare(strict_types=1);

// "Koneksi AI" of the Platform Admin (D-278). `{0}` is filled in on the page, `:name` on the server.
return [
    'title' => 'Koneksi AI',
    'description' => 'Layanan AI yang menjawab pertanyaan pengunjung di situs semua sekolah.',
    'add' => 'Tambah koneksi',

    'status' => [
        'on' => 'AI menyala untuk platform ini.',
        'off' => 'AI sedang dimatikan untuk platform ini. Koneksi di bawah belum dipakai sekolah mana pun.',
        'noneActive' => 'AI menyala, tetapi belum ada koneksi yang aktif. Aktifkan minimal satu koneksi.',
        'settings' => 'Buka pengaturan AI',
    ],

    'how' => [
        'title' => 'Cara kerja giliran',
        'turns' => 'Koneksi aktif dipakai bergantian: pertanyaan baru masuk ke koneksi yang paling lama belum dipakai. Jika sama-sama belum dipakai, yang lebih atas didahulukan.',
        'rest' => 'Koneksi yang gagal beristirahat {0} menit untuk semua sekolah, dan koneksi berikutnya langsung mencoba menjawab.',
    ],

    'list' => [
        'label' => 'Daftar koneksi AI',
        'emptyTitle' => 'Belum ada koneksi AI',
        'emptyDescription' => 'Tambahkan satu koneksi dengan API key dari layanan AI yang Anda pakai.',
        'provider' => 'Layanan',
        'model' => 'Model',
        'baseUrl' => 'Alamat dasar',
        'key' => 'API key',
        'keyStored' => 'Tersimpan',
        'keyMissing' => 'Belum diisi',
        'lastUsed' => 'Terakhir dipakai',
        'neverUsed' => 'Belum pernah',
        'lastError' => 'Kesalahan terakhir ({0})',
        'active' => 'Aktif',
        'inactive' => 'Tidak aktif',
        'activeLabel' => 'Pakai koneksi {0}',
        'resting' => 'Istirahat sampai {0}',
        'edit' => 'Ubah',
        'editLabel' => 'Ubah koneksi {0}',
        'delete' => 'Hapus',
        'deleteLabel' => 'Hapus koneksi {0}',
        'orderFailed' => 'Urutan belum tersimpan. Muat ulang halaman, lalu coba lagi.',
    ],

    'delete' => [
        'title' => 'Hapus koneksi {0}?',
        'description' => 'API key yang tersimpan ikut terhapus. Pertanyaan berikutnya dijawab oleh koneksi lain yang aktif.',
        'confirm' => 'Hapus koneksi',
    ],

    'test' => [
        'button' => 'Tes koneksi',
        'label' => 'Tes koneksi {0}',
        'running' => 'Mengetes…',
        'ok' => 'Koneksi berhasil. Jawaban diterima dalam :seconds detik.',
        'failed' => 'Koneksi belum berhasil (:seconds detik). Periksa API key, nama model, dan saldo di layanan AI, lalu coba lagi.',
        'detail' => 'Pesan dari layanan: {0}',
    ],

    'form' => [
        'addTitle' => 'Tambah koneksi AI',
        'editTitle' => 'Ubah koneksi {0}',
        'description' => 'Setelah disimpan, tekan Tes koneksi untuk memastikan layanannya menjawab.',
        'name' => 'Nama koneksi',
        'nameHint' => 'Hanya terlihat oleh Admin Platform. Contoh: Utama, Cadangan 1.',
        'provider' => 'Layanan AI',
        'baseUrl' => 'Alamat dasar (base URL)',
        'baseUrlHint' => 'Harus diawali https:// dan bisa dibuka dari internet, tanpa /chat/completions di akhir. Contoh: https://api.layanan-ai.com/v1.',
        'model' => 'Nama model',
        'modelHint' => 'Salin persis dari halaman model di layanan AI.',
        'key' => 'API key',
        'keyHint' => 'API key disimpan terenkripsi dan tidak bisa dilihat lagi setelah disimpan.',
        'keyKeep' => 'API key sudah tersimpan. Biarkan kosong jika tidak ingin menggantinya.',
        'keyAgain' => 'Layanan atau alamat dasar berubah. Isi API key lagi agar key lama tidak terkirim ke tempat lain.',
        'keyPlaceholder' => 'Tidak ditampilkan',
        'timeout' => 'Batas waktu jawaban (detik)',
        'timeoutHint' => '5 sampai 30 detik.',
        'maxTokens' => 'Panjang jawaban paling banyak (token)',
        'maxTokensHint' => '50 sampai 4.000 token. 500 token kira-kira 350 kata.',
        'temperature' => 'Temperature',
        'temperatureHint' => '0 sampai 2. Kosongkan untuk memakai nilai bawaan layanan.',
        'active' => 'Pakai koneksi ini',
        'activeHint' => 'Koneksi yang tidak aktif tetap tersimpan dan bisa dites.',
        'save' => 'Simpan koneksi',
        'cancel' => 'Batal',
    ],

    'flash' => [
        'added' => 'Koneksi :name ditambahkan.',
        'saved' => 'Koneksi :name disimpan.',
        'keyReplaced' => 'Koneksi :name disimpan dengan API key yang baru.',
        'deleted' => 'Koneksi :name dihapus.',
    ],

    // Written by the server itself while it calls a service; shown as the last error or the test result.
    'errors' => [
        'address' => 'Alamat dasar tidak boleh dipakai.',
        'notFound' => 'Alamat dasar tidak ditemukan. Periksa ejaannya.',
        'internal' => 'Alamat dasar mengarah ke jaringan internal, jadi tidak dihubungi.',
        'empty' => 'Layanan tidak mengirim jawaban.',
    ],

    'validation' => [
        'name' => 'Isi nama koneksi, paling banyak 80 huruf.',
        'nameTaken' => 'Nama ini sudah dipakai koneksi lain.',
        'provider' => 'Pilih layanan AI dari daftar.',
        'addressRequired' => 'Isi alamat dasar dari layanan AI ini.',
        'addressRefused' => 'Alamat dasar harus diawali https:// dan bisa dibuka dari internet. Alamat lokal atau jaringan internal tidak boleh dipakai.',
        'model' => 'Isi nama model tanpa spasi, persis seperti di layanan AI.',
        'keyRequired' => 'Isi API key dari layanan AI.',
        'keyFormat' => 'API key harus 8 sampai 500 karakter tanpa spasi. Salin ulang dari layanan AI.',
        'keyNeeded' => 'Isi API key lagi karena layanan atau alamat dasar berubah.',
        'timeout' => 'Batas waktu harus 5 sampai 30 detik.',
        'maxTokens' => 'Panjang jawaban harus 50 sampai 4000 token.',
        'temperature' => 'Temperature harus angka 0 sampai 2, misalnya 0,3.',
        'active' => 'Pilih aktif atau tidak aktif.',
        'order' => 'Daftar koneksi sudah berubah. Urutan terbaru ditampilkan; silakan urutkan lagi.',
    ],
];
