<?php

/**
 * Daftar Ulang (overhaul stage 15, D-160): lookup, workspace, statuses, exceptions and paper originals.
 * English keys, friendly Indonesian values (spmb-copy). Owned by package a1; `placeholder` and `tabs` are shared
 * with the workspace tab registry. Status labels: lang('Status.reregistration.<code>'), lang('Status.interview.<code>').
 */
return [
    'title' => 'Daftar Ulang',

    // Workspace tabs (core ones; extension tabs carry their own label).
    'tabs' => [
        'summary'   => 'Ringkasan',
        'documents' => 'Berkas Asli',
    ],

    // PlaceholderTab: areas a later stage builds.
    'placeholder' => [
        'title' => '{0} segera hadir',
        'text'  => 'Bagian ini sedang disiapkan. Statusnya tetap tercatat di sini.',
    ],

    // Lookup page (Cari).
    'lookup' => [
        'intro'       => 'Cari murid yang diterima lewat nomor pendaftaran atau kode QR di kartunya.',
        'title'       => 'Cari murid',
        'scanIntro'   => 'Arahkan kamera ke kode QR di kartu pendaftaran, atau ketik nomor pendaftaran.',
        'label'       => 'Nomor pendaftaran atau kode kartu',
        'help'        => 'Alat pemindai USB juga bisa dipakai: arahkan ke kode QR, lalu tunggu.',
        'button'      => 'Cari',
        'required'    => 'Ketik nomor pendaftaran atau pindai kartu dulu.',
        'notFound'    => 'Nomor pendaftaran atau kartu tidak ditemukan. Periksa lagi nomornya.',
        'revoked'     => 'Kartu ini sudah tidak berlaku karena sudah diganti kartu baru. Minta orang tua menunjukkan kartu terbaru, atau ketik nomor pendaftarannya.',
        'notEligible' => '{0} ({1}) belum bisa daftar ulang. {2}',
    ],
    'camera' => [
        'start'    => 'Nyalakan kamera',
        'stop'     => 'Matikan kamera',
        'starting' => 'Menyalakan kamera…',
        'none'     => 'Kamera tidak bisa dipakai di perangkat ini. Ketik nomor pendaftaran di bawah.',
        'denied'   => 'Kamera belum diizinkan. Izinkan kamera di pengaturan browser, atau ketik nomor pendaftaran.',
        'video'    => 'Gambar dari kamera',
    ],
    'inProgress' => [
        'title'      => 'Sedang diproses',
        'intro'      => 'Daftar ulang tahun ini yang belum selesai. Pilih untuk melanjutkan.',
        'emptyTitle' => 'Tidak ada yang sedang diproses',
        'emptyText'  => 'Daftar ulang yang sudah dimulai tetapi belum selesai akan muncul di sini.',
        'startedAt'  => 'Dimulai {0}',
        'resume'     => 'Lanjutkan',
        'resumeFor'  => 'Lanjutkan daftar ulang {0}',
    ],

    // Why a child cannot re-register (Services\Lookup::reason).
    'reason' => [
        'deleted'   => 'Data pendaftaran ini sudah dihapus.',
        'cancelled' => 'Pendaftaran dibatalkan.',
        'noResult'  => 'Belum ada hasil seleksi yang diumumkan.',
        'scheduled' => 'Hasil seleksi baru diumumkan pada {0}.',
        'outcome'   => 'Hasil seleksi: {0}. Hanya murid yang diterima yang bisa daftar ulang.',
    ],

    // Workspace.
    'workspace' => [
        'intro'       => 'Daftar ulang untuk nomor pendaftaran {0}.',
        'placedClass' => 'Diterima di',
        'statuses'    => 'Status per bagian',
        'findOther'   => 'Cari murid lain',
        'detail'      => 'Lihat data pendaftar',
        'notEligible' => 'Anak ini belum bisa daftar ulang.',
        'unknownTab'  => 'Bagian ini belum bisa ditampilkan.',
    ],
    'areas' => [
        'reregistration' => 'Daftar ulang',
        'administration' => 'Berkas asli',
    ],
    'summary' => [
        'title'           => 'Status daftar ulang',
        'status'          => 'Status',
        'started'         => 'Dimulai',
        'confirmed'       => 'Dikonfirmasi',
        'proofNumber'     => 'Nomor bukti',
        'exceptionReason' => 'Alasan pengecualian:',
        'stopReason'      => 'Alasan:',
    ],
    'blockers' => [
        'title' => 'Yang belum selesai',
        'intro' => 'Semua hal ini perlu selesai sebelum daftar ulang dikonfirmasi.',
        'none'  => 'Semua sudah lengkap. Daftar ulang bisa dikonfirmasi.',
    ],
    'actions' => [
        'title' => 'Tindakan',
    ],
    'notes' => [
        'title' => 'Catatan petugas',
        'label' => 'Catatan',
        'help'  => 'Hanya terlihat oleh petugas. Tidak tercetak di bukti daftar ulang.',
        'save'  => 'Simpan catatan',
    ],
    'whoBy' => 'oleh {0}, {1}',
    'whoAt' => '{0}',

    'start'                   => 'Mulai daftar ulang',
    'confirm'                 => 'Konfirmasi daftar ulang',
    'confirmException'        => 'Konfirmasi dengan pengecualian',
    'confirmTitle'            => 'Konfirmasi daftar ulang {0}?',
    'confirmText'             => 'Status daftar ulang menjadi "Sudah daftar ulang" dan nomor bukti dibuat.',
    'confirmBlocked'          => 'Selesaikan dulu yang belum, atau minta Admin Sekolah mengonfirmasi dengan pengecualian.',
    'exceptionTitle'          => 'Konfirmasi daftar ulang {0} dengan pengecualian?',
    'exceptionText'           => 'Masih ada yang belum selesai:',
    'exceptionSubmit'         => 'Konfirmasi',
    'withdraw'                => 'Mengundurkan diri',
    'withdrawTitle'           => 'Catat {0} mengundurkan diri?',
    'withdrawText'            => 'Daftar ulang dihentikan. Admin Sekolah bisa membukanya lagi jika perlu.',
    'cancel'                  => 'Batalkan daftar ulang',
    'cancelTitle'             => 'Batalkan daftar ulang {0}?',
    'cancelText'              => 'Daftar ulang dihentikan. Admin Sekolah bisa membukanya lagi jika perlu.',
    'reopen'                  => 'Buka lagi',
    'reopenTitle'             => 'Buka lagi daftar ulang {0}?',
    'reopenText'              => 'Status kembali menjadi "Sedang diproses". Nomor bukti yang sudah ada tetap dipakai.',
    'interviewException'      => 'Kecualikan wawancara',
    'interviewExceptionTitle' => 'Kecualikan wawancara {0}?',
    'interviewExceptionText'  => 'Wawancara orang tua tidak lagi menghalangi konfirmasi daftar ulang.',
    'proof'                   => 'Unduh bukti',
    'closedHint'              => 'Daftar ulang ini sudah selesai. Hanya Admin Sekolah yang bisa membukanya lagi.',
    'cancelButton'            => 'Batal',
    'reasonLabel'             => 'Alasan',
    'reasonHelp'              => 'Paling sedikit {0} huruf. Alasan ini tercatat di riwayat.',
    'reasonRequired'          => 'Tulis alasan, paling sedikit {0} huruf.',
    'reasonTooLong'           => 'Alasan paling banyak {0} huruf.',
    'notesTooLong'            => 'Catatan paling banyak {0} huruf.',

    // Results of the actions (flash messages).
    'startDone'            => 'Daftar ulang dimulai.',
    'startAlready'         => 'Daftar ulang ini sudah dimulai.',
    'confirmDone'          => 'Daftar ulang dikonfirmasi. Nomor bukti: {0}.',
    'confirmDoneException' => 'Daftar ulang dikonfirmasi dengan pengecualian. Nomor bukti: {0}.',
    'withdrawDone'         => 'Tercatat mengundurkan diri.',
    'cancelDone'           => 'Daftar ulang dibatalkan.',
    'reopenDone'           => 'Daftar ulang dibuka lagi.',
    'notesDone'            => 'Catatan disimpan.',
    'nothingChanged'       => 'Tidak ada yang berubah.',

    // Refusals.
    'notFound'         => 'Data pendaftaran tidak ditemukan.',
    'refused'          => 'Anak ini belum bisa daftar ulang. {0}',
    'notStarted'       => 'Mulai daftar ulang dulu.',
    'closedAlready'    => 'Daftar ulang ini sudah selesai atau dihentikan. Buka lagi dulu jika perlu.',
    'notClosed'        => 'Daftar ulang ini masih berjalan, jadi tidak perlu dibuka lagi.',
    'blockedNoRight'   => 'Masih ada yang belum selesai. Minta Admin Sekolah mengonfirmasi dengan pengecualian.',
    'blockerOriginals' => 'Berkas asli wajib belum diterima: {0}.',
    'auditBlockers'    => 'Belum selesai: {0}',

    // Berkas Asli tab.
    'originals' => [
        'title'           => 'Berkas asli',
        'progress'        => '{0} dari {1} berkas wajib sudah diterima.',
        'noneRequired'    => 'Tidak ada berkas wajib.',
        'empty'           => 'Belum ada jenis berkas. Admin Sekolah bisa menambahkannya di Pengaturan Berkas.',
        'readOnly'        => 'Daftar ulang ini dihentikan, jadi berkas asli tidak bisa dicatat. Buka lagi dulu jika perlu.',
        'required'        => 'Wajib',
        'optional'        => 'Tidak wajib',
        'berkas'          => 'Saat pendaftaran:',
        'paperAt'         => 'kertas diterima {0}',
        'notYet'          => 'Berkas asli belum diterima.',
        'receivedBy'      => 'Berkas asli diterima {0}.',
        'returnedBy'      => 'Dikembalikan ke orang tua {0}.',
        'note'            => 'Catatan',
        'noteHelp'        => 'Tidak wajib. Misalnya: aslinya hanya ditunjukkan, fotokopi disimpan.',
        'noteButton'      => 'Catatan',
        'noteFor'         => 'Catatan untuk {0}',
        'noteTitle'       => 'Catatan berkas {0}',
        'noteSave'        => 'Simpan catatan',
        'noteTooLong'     => 'Catatan paling banyak {0} huruf.',
        'receive'         => 'Terima',
        'receiveFor'      => 'Terima berkas asli {0}',
        'return'          => 'Kembalikan',
        'returnFor'       => 'Kembalikan berkas asli {0}',
        'clear'           => 'Batalkan catatan',
        'clearFor'        => 'Batalkan catatan berkas {0}',
        'clearTitle'      => 'Batalkan catatan berkas {0}?',
        'clearText'       => 'Catatan terima, kembalikan, dan catatan berkas ini dihapus. Riwayatnya tetap tersimpan.',
        'receiveDone'     => 'Berkas asli dicatat sudah diterima.',
        'returnDone'      => 'Berkas asli dicatat sudah dikembalikan.',
        'clearDone'       => 'Catatan berkas asli dibatalkan.',
        'noteDone'        => 'Catatan berkas disimpan.',
        'alreadyReceived' => 'Berkas asli {0} sudah tercatat diterima.',
        'notReceived'     => 'Berkas asli {0} belum diterima, jadi belum bisa dikembalikan.',
        'alreadyReturned' => 'Berkas asli {0} sudah tercatat dikembalikan.',
        'nothingToClear'  => 'Belum ada catatan untuk berkas {0}.',
        'unknownType'     => 'Jenis berkas ini tidak ditemukan atau sudah tidak dipakai.',
        'stopped'         => 'Daftar ulang ini dihentikan, jadi berkas asli tidak bisa dicatat. Buka lagi dulu jika perlu.',
    ],
];
