<?php

/**
 * Labels for the audit log viewer (Riwayat), merged by AuditPresenter.
 * Owned by the coordinator; work packages ask for new events in their report.
 * Interview entries never carry income values (D-126, D-161): only that the income part changed.
 */
return [
    'events' => [
        'reregistration_started'           => 'Daftar ulang dimulai',
        'reregistration_confirmed'         => 'Daftar ulang dikonfirmasi',
        'reregistration_exception'         => 'Daftar ulang dengan pengecualian',
        'reregistration_withdrawn'         => 'Murid mengundurkan diri',
        'reregistration_cancelled'         => 'Daftar ulang dibatalkan',
        'reregistration_reopened'          => 'Daftar ulang dibuka lagi',
        'reregistration_document_received' => 'Berkas asli diterima',
        'reregistration_document_returned' => 'Berkas asli dikembalikan',
        'reregistration_document_cleared'  => 'Catatan berkas asli dihapus',
        'interview_saved'                  => 'Wawancara disimpan',
        'interview_finished'               => 'Wawancara selesai',
        'interview_exception'              => 'Wawancara dengan pengecualian',
        'interview_reopened'               => 'Wawancara dibuka lagi',
        'reregistrations_exported'         => 'Data daftar ulang diunduh',
    ],
    'eventColors' => [
        'reregistration_started'           => 'blue',
        'reregistration_confirmed'         => 'green',
        'reregistration_exception'         => 'yellow',
        'reregistration_withdrawn'         => 'red',
        'reregistration_cancelled'         => 'red',
        'reregistration_reopened'          => 'yellow',
        'reregistration_document_received' => 'green',
        'reregistration_document_returned' => 'blue',
        'reregistration_document_cleared'  => 'yellow',
        'interview_saved'                  => 'blue',
        'interview_finished'               => 'green',
        'interview_exception'              => 'yellow',
        'interview_reopened'               => 'yellow',
        'reregistrations_exported'         => 'blue',
    ],
    'subjects' => [
        'reregistrations'          => 'Daftar ulang',
        'reregistration_documents' => 'Berkas asli',
        'interviews'               => 'Wawancara',
        'interview_guardians'      => 'Wawancara orang tua',
        'occupations'              => 'Daftar pekerjaan',
        'education_levels'         => 'Daftar pendidikan',
        'income_bands'             => 'Daftar rentang penghasilan',
    ],
    'fields' => [
        'status'             => 'Status',
        'exception_reason'   => 'Alasan pengecualian',
        'proof_number'       => 'Nomor bukti',
        'notes'              => 'Catatan',
        'note'               => 'Catatan',
        'received_at'        => 'Diterima',
        'returned_at'        => 'Dikembalikan',
        'document_type_id'   => 'Berkas',
        'occupation_id'      => 'Pekerjaan',
        'occupation_other'   => 'Pekerjaan lain',
        'education_level_id' => 'Pendidikan',
        'income'             => 'Penghasilan',
        'dependants'         => 'Jumlah tanggungan',
        'interviewer_id'     => 'Pewawancara',
    ],
];
