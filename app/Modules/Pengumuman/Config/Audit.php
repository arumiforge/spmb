<?php

/**
 * Labels for the audit log viewer (Riwayat), merged by AuditPresenter.
 * Owned by the coordinator; work packages ask for new events in their report.
 */
return [
    'events' => [
        'announcement_approved'  => 'Pengumuman disetujui',
        'announcement_returned'  => 'Pengumuman dikembalikan ke draf',
        'announcement_published' => 'Pengumuman terbit',
        'result_decided'         => 'Hasil seleksi ditetapkan',
        'result_approved'        => 'Hasil seleksi disetujui',
        'result_returned'        => 'Hasil seleksi dibuka lagi',
        'result_attached'        => 'Hasil seleksi dimasukkan ke pengumuman',
        'result_published'       => 'Hasil seleksi diumumkan',
    ],
    'eventColors' => [
        'announcement_approved'  => 'green',
        'announcement_returned'  => 'yellow',
        'announcement_published' => 'green',
        'result_decided'         => 'blue',
        'result_approved'        => 'green',
        'result_returned'        => 'yellow',
        'result_attached'        => 'blue',
        'result_published'       => 'green',
    ],
    'subjects' => [
        'announcements'     => 'Pengumuman',
        'admission_results' => 'Hasil seleksi',
    ],
    'settingGroups' => [
        'Pengumuman' => 'Pengaturan Hasil Seleksi',
    ],
    'fields' => [
        'title'           => 'Judul',
        'body'            => 'Isi',
        'publish_at'      => 'Waktu terbit',
        'outcome'         => 'Hasil',
        'class_type_id'   => 'Diterima di kelas',
        'announcement_id' => 'Pengumuman',
        'audience'        => 'Penerima',
        'kind'            => 'Jenis',
        'wave_id'         => 'Gelombang',
        'slug'            => 'Alamat halaman',
        'status'          => 'Status',
        'note'            => 'Catatan',
    ],
];
