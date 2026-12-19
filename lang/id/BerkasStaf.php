<?php

declare(strict_types=1);

// Berkas for staff (D-253): the queue, checks, paper receipts, replacements and the receipt PDF.
return [
    'title' => 'Periksa Berkas',
    'intro' => 'Berkas calon murid tahun ajaran ini. Yang paling lama menunggu diperiksa tampil paling atas.',

    'status' => [
        'belum' => 'Belum ada',
        'diunggah' => 'Menunggu diperiksa',
        'diterima' => 'Diterima',
        'ditolak' => 'Ditolak',
        'perlu_diperbaiki' => 'Perlu diperbaiki',
    ],

    'progress' => [
        'incomplete' => 'Belum lengkap',
        'pending' => 'Menunggu diperiksa',
        'to_follow' => 'Menyusul',
        'complete' => 'Lengkap',
    ],

    'queue' => [
        'search' => 'Cari nama atau nomor pendaftaran',
        'type' => 'Jenis berkas',
        'allTypes' => 'Semua jenis',
        'status' => 'Status berkas',
        'allStatuses' => 'Semua status',
        'wave' => 'Gelombang',
        'allWaves' => 'Semua gelombang',
        'number' => 'Nomor pendaftaran',
        'name' => 'Nama calon murid',
        'waiting' => 'Menunggu diperiksa',
        'waitingCount' => '{count} berkas',
        'waitingNone' => 'Tidak ada',
        'since' => 'sejak {date}',
        'progress' => 'Kelengkapan',
        'open' => 'Buka berkas',
        'openLabel' => 'Buka berkas {name}',
        'emptyTitle' => 'Tidak ada berkas yang cocok',
        'emptyDescription' => 'Coba ubah kata pencarian atau pilihan filter.',
    ],

    'panel' => [
        'title' => 'Berkas {name}',
        'description' => 'Nomor pendaftaran {number}',
        'groupUpload' => 'Diunggah lewat formulir',
        'groupPaper' => 'Berkas kertas',
        'required' => 'Wajib',
        'optional' => 'Tidak wajib',
        'mayFollow' => 'Boleh menyusul',
        'atReregistration' => 'Diserahkan saat daftar ulang',
        'acceptedEarlier' => 'Sudah diterima di pendaftaran sebelumnya',
        'uploadedByStaff' => 'Diunggah oleh {name}',
        'checkedLine' => 'Diperiksa {date} oleh {name}',
        'receivedLine' => 'Diterima {date} oleh {name}',
        'noteLine' => 'Catatan: {note}',
        'noFile' => 'Belum ada berkas.',
        'view' => 'Lihat',
        'viewLabel' => 'Lihat {name}',
        'review' => 'Periksa',
        'receive' => 'Catat diterima',
        'replace' => 'Ganti berkas',
        'upload' => 'Unggah berkas',
        'receipt' => 'Cetak tanda terima',
        'cancelled' => 'Pendaftaran ini dibatalkan, jadi berkasnya tidak bisa diubah.',
        'empty' => 'Belum ada jenis berkas yang perlu diserahkan.',
        'someone' => 'petugas',
        'cancel' => 'Batal',
    ],

    'review' => [
        'title' => 'Periksa {name}',
        'verdict' => 'Hasil pemeriksaan',
        'accept' => 'Terima',
        'acceptHelp' => 'Berkas sesuai dan terbaca jelas.',
        'fix' => 'Minta perbaiki',
        'fixHelp' => 'Berkas kurang jelas atau kurang lengkap. Keluarga perlu mengirim ulang.',
        'reject' => 'Tolak',
        'rejectHelp' => 'Berkas salah atau tidak bisa dipakai.',
        'note' => 'Catatan untuk calon murid',
        'noteHelp' => 'Wajib diisi jika berkas diminta diperbaiki atau ditolak. Tulis apa yang perlu dilakukan.',
        'save' => 'Simpan hasil',
    ],

    'receive' => [
        'title' => 'Catat {name} diterima',
        'intro' => 'Catat bahwa berkas kertas ini sudah Anda terima dari keluarga.',
        'note' => 'Catatan (boleh dikosongkan)',
        'noteHelp' => 'Misalnya: fotokopi 2 lembar.',
        'save' => 'Simpan',
    ],

    'replace' => [
        'uploadTitle' => 'Unggah {name}',
        'uploadIntro' => 'Unggah berkas dari keluarga. Berkas ini tetap perlu diperiksa.',
        'uploadFile' => 'Berkas',
        'title' => 'Ganti {name}',
        'intro' => 'Unggah berkas pengganti dari keluarga. Berkas ini tetap perlu diperiksa.',
        'file' => 'Berkas pengganti',
        'help' => 'Format {types}, paling besar {size}.',
        'save' => 'Unggah',
    ],

    'flash' => [
        'diterima' => '{name} diterima.',
        'ditolak' => '{name} ditolak.',
        'perlu_diperbaiki' => '{name} diminta diperbaiki.',
        'received' => '{name} dicatat sudah diterima.',
        'replaced' => 'Berkas {name} sudah disimpan dan menunggu diperiksa.',
    ],

    'errors' => [
        'verdict' => 'Pilih hasil pemeriksaan.',
        'noteRequired' => 'Tulis alasannya agar pendaftar tahu apa yang perlu diperbaiki.',
        'cancelled' => 'Pendaftaran ini dibatalkan, jadi berkasnya tidak bisa diubah.',
        'paperOnly' => 'Berkas kertas cukup dicatat saat diterima.',
        'uploadOnly' => 'Berkas ini diunggah, bukan diserahkan dalam bentuk kertas.',
        'noFile' => 'Belum ada berkas yang bisa diperiksa.',
        'file' => 'Pilih berkas yang akan diunggah.',
    ],

    'receipt' => [
        'title' => 'Tanda Terima Berkas',
        'filename' => 'tanda terima berkas {number}',
        'number' => 'Nomor pendaftaran',
        'name' => 'Nama calon murid',
        'wave' => 'Gelombang',
        'document' => 'Berkas',
        'date' => 'Tanggal diterima',
        'by' => 'Diterima oleh',
        'rowNote' => 'Catatan',
        'none' => 'Belum ada berkas kertas yang diterima.',
        'printed' => 'Dicetak {date}',
        'signature' => 'Petugas',
    ],
];
