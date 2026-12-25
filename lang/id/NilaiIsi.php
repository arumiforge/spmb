<?php

declare(strict_types=1);

/*
 * "Isi Nilai" (R15b, D-123, D-155): the session list, the score sheet of one session and the history of a value. Lines
 * the server fills take `:name`, lines under `ui` take `{name}`. The messages of the rules are in Nilai.
 */
return [
    'crumb' => 'Tes',
    'title' => 'Isi Nilai',
    'description' => 'Pilih sesi tes, lalu isi nilai peserta yang hadir.',
    'sheetTitle' => 'Nilai :name',
    'savedDrafts' => ':n nilai tersimpan sebagai draf.',
    'savedNotes' => 'Catatan sudah tersimpan.',
    'savedNothing' => 'Tidak ada yang berubah. Isinya sama dengan yang sudah tersimpan.',
    'saveFailed' => 'Nilai belum tersimpan. Perbaiki isian yang diberi tanda merah, lalu simpan lagi.',

    'ui' => [
        'todayTitle' => 'Sesi hari ini',
        'todayEmpty' => 'Tidak ada sesi tes hari ini.',
        'otherTitle' => 'Sesi di hari lain',
        'past' => 'Sudah lewat',
        'upcoming' => 'Akan datang',
        'pastEmpty' => 'Belum ada sesi yang sudah lewat.',
        'upcomingEmpty' => 'Tidak ada sesi yang akan datang.',
        'morePast' => 'Tampilkan lebih banyak',
        'noSessionsTitle' => 'Belum ada sesi tes',
        'noSessionsText' => 'Sesi tes tahun ajaran ini akan muncul di sini setelah dibuat.',
        'noComponents' => 'Belum ada komponen nilai yang dipakai, jadi nilai belum bisa diisi.',
        'askComponents' => 'Minta Admin Sekolah mengatur komponen nilai.',
        'setComponents' => 'Atur komponen nilai',
        'came' => '{came} dari {seated} peserta hadir',
        'nobodyCame' => 'Belum ada peserta yang dicatat hadir',
        'complete' => '{complete} dari {came} nilai lengkap',
        'allComplete' => 'Lengkap',
        'openSheet' => 'Isi nilai',

        'back' => 'Kembali ke daftar sesi',
        'seated' => 'Peserta',
        'eligible' => 'Hadir',
        'completeCount' => 'Nilai lengkap',
        'intro' => 'Isi nilai peserta yang hadir, lalu simpan. Nilai masih bisa diubah sampai disetujui.',
        'keys' => 'Tab ke kotak berikutnya, Enter ke peserta berikutnya, Ctrl+S untuk menyimpan, Alt+R untuk melihat riwayat nilai.',
        'otherYear' => 'Sesi ini milik {year}, bukan tahun ajaran yang sedang berjalan. Pastikan Anda membuka sesi yang benar.',
        'rosterEmptyTitle' => 'Belum ada peserta di sesi ini',
        'rosterEmptyText' => 'Peserta muncul di sini setelah dijadwalkan ke sesi ini.',
        'seat' => 'No.',
        'participant' => 'Peserta',
        'note' => 'Catatan',
        'noteFor' => 'Catatan untuk {name}',
        'notePlaceholder' => 'Tidak wajib',
        'cellFor' => '{component} untuk {name}',
        'range' => '{min} sampai {max}',
        'choose' => 'Pilih',
        'emptyValue' => '–',
        'absent' => 'Tidak hadir',
        'notPresent' => 'Belum dicatat hadir',
        'locked' => 'Sudah disetujui. Minta Admin Sekolah membukanya bila perlu diubah.',
        'save' => 'Simpan draf',
        'saving' => 'Menyimpan…',
        'unsaved' => '{n} perubahan belum disimpan',
        'allSaved' => 'Semua perubahan sudah tersimpan.',
        'nothingToSave' => 'Belum ada perubahan untuk disimpan.',
        'leave' => 'Ada nilai yang belum disimpan. Tetap tinggalkan halaman ini?',

        'history' => [
            'for' => 'Riwayat {component} untuk {name}',
            'loading' => 'Memuat riwayat…',
            'failed' => 'Riwayat belum bisa dimuat. Tutup lalu buka lagi.',
            'version' => 'Perubahan ke-{n}',
            'cleared' => 'Dikosongkan',
            'note' => 'Catatan: {note}',
            'reason' => 'Alasan: {reason}',
            'by' => 'oleh {name}',
        ],
    ],
];
