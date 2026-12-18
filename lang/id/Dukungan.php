<?php

declare(strict_types=1);

/**
 * Support access (D-209): the school's page "Akses dukungan", the platform page and the "Mode bantuan" banner.
 * Staff pages are Indonesian only. Friendly, plain Indonesian; see the spmb-copy skill.
 */
return [
    'school' => [
        'title' => 'Akses dukungan',
        'description' => 'Izinkan tim Arumi Studios masuk ke sistem sekolah untuk membantu Anda, selama waktu yang Anda tentukan.',
        'breadcrumbUsers' => 'Pengguna',

        'statusOn' => 'Akses dukungan sedang aktif',
        'statusOnDetail' => 'Tim dukungan boleh masuk sampai {until} dengan peran {role}. Diaktifkan oleh {by}.',
        'statusOff' => 'Akses dukungan sedang mati',
        'statusOffDetail' => 'Tim dukungan tidak bisa masuk ke sistem sekolah Anda.',
        'planOff' => 'Akses dukungan belum termasuk dalam paket sekolah Anda. Hubungi tim Arumi Studios jika Anda membutuhkannya.',
        'noChildData' => 'Tim dukungan tidak bisa membuka hasil wawancara orang tua. Semua yang mereka ubah tercatat di riwayat perubahan.',

        'formTitle' => 'Nyalakan akses dukungan',
        'formEditTitle' => 'Ubah akses dukungan',
        'until' => 'Berlaku sampai',
        'untilHelp' => 'Paling lama {days} hari dari sekarang. Setelah waktu ini, akses mati sendiri.',
        'role' => 'Peran tim dukungan',
        'roleHelp' => 'Tim dukungan hanya bisa melakukan apa yang boleh dilakukan peran ini.',
        'start' => 'Nyalakan akses',
        'update' => 'Simpan perubahan',
        'stop' => 'Matikan akses',
        'stopTitle' => 'Matikan akses dukungan?',
        'stopDescription' => 'Tim dukungan yang sedang masuk akan langsung keluar.',

        'sessionsTitle' => 'Riwayat kunjungan tim dukungan',
        'sessionsEmpty' => 'Tim dukungan belum pernah masuk.',
        'colName' => 'Nama',
        'colStarted' => 'Mulai',
        'colEnded' => 'Selesai',
        'colReason' => 'Keterangan',
        'active' => 'Sedang masuk',
        'endSession' => 'Keluarkan',
        'endSessionTitle' => 'Keluarkan {name}?',
        'endSessionDescription' => 'Tim dukungan ini akan langsung keluar dari sistem sekolah.',

        'started' => 'Akses dukungan sudah dinyalakan.',
        'ended' => 'Akses dukungan sudah dimatikan.',
        'sessionEnded' => 'Tim dukungan sudah dikeluarkan.',
    ],

    'reasons' => [
        'signed_out' => 'Keluar sendiri',
        'grant_ended' => 'Akses dukungan berakhir',
        'ended_by_school' => 'Dikeluarkan oleh sekolah',
        'ended_by_platform' => 'Diakhiri oleh tim dukungan',
        'expired' => 'Tidak aktif terlalu lama',
    ],

    'validation' => [
        'plan' => 'Akses dukungan belum termasuk dalam paket sekolah Anda.',
        'untilRequired' => 'Isi tanggal dan jam berakhirnya akses.',
        'untilInvalid' => 'Tanggal dan jam belum benar. Coba pilih lagi.',
        'untilPast' => 'Pilih waktu yang belum lewat.',
        'untilTooLate' => 'Akses dukungan paling lama :days hari dari sekarang.',
        'role' => 'Pilih salah satu peran yang tersedia.',
    ],

    'platform' => [
        'title' => 'Akses dukungan',
        'description' => 'Sekolah yang sedang mengizinkan tim dukungan masuk.',
        'colSchool' => 'Sekolah',
        'colUntil' => 'Berlaku sampai',
        'colRole' => 'Peran',
        'enter' => 'Masuk',
        'empty' => 'Belum ada sekolah yang menyalakan akses dukungan.',
        'grantGone' => 'Akses dukungan sekolah ini sudah berakhir.',
    ],

    'handover' => [
        'invalid' => 'Tautan masuk ini sudah dipakai atau sudah tidak berlaku. Minta tautan baru dari panel platform.',
    ],

    'banner' => [
        'title' => 'Mode bantuan',
        'detail' => 'Anda masuk sebagai tim dukungan ({name}) dengan peran {role}, sampai {until}. Semua perubahan tercatat.',
    ],

    'signedOut' => 'Sesi bantuan sudah berakhir, jadi Anda sudah keluar.',
];
