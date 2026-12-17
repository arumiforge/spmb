<?php

/**
 * Labels for the audit log viewer (Riwayat), merged by AuditPresenter. The provider token is never logged.
 * Owned by the coordinator; work packages ask for new events in their report.
 */
return [
    'events' => [
        'notification_template_created' => 'Templat pesan dibuat',
        'notification_template_updated' => 'Templat pesan diubah',
        'notification_template_deleted' => 'Templat pesan dihapus',
        'notification_provider_updated' => 'Layanan WhatsApp diubah',
        'notification_batch_created'    => 'Pesan WhatsApp dikirim',
        'notification_retried'          => 'Pesan WhatsApp dikirim ulang',
        'notification_cancelled'        => 'Pesan WhatsApp dibatalkan',
    ],
    'eventColors' => [
        'notification_template_created' => 'green',
        'notification_template_updated' => 'blue',
        'notification_template_deleted' => 'red',
        'notification_provider_updated' => 'yellow',
        'notification_batch_created'    => 'green',
        'notification_retried'          => 'blue',
        'notification_cancelled'        => 'yellow',
    ],
    'subjects' => [
        'notification_templates' => 'Templat pesan',
        'notification_batches'   => 'Pengiriman pesan',
        'notifications'          => 'Pesan WhatsApp',
    ],
    'settingGroups' => [
        'Pesan' => 'Layanan WhatsApp',
    ],
    'boolFields' => ['is_active'],
    'fields'     => [
        'name'         => 'Nama templat',
        'body'         => 'Isi pesan',
        'event'        => 'Dikirim otomatis saat',
        'is_active'    => 'Templat menyala',
        'driver'       => 'Layanan',
        'fonnteDevice' => 'Nomor WhatsApp pengirim',
        'token'        => 'Token Fonnte',
        'webhook'      => 'Alamat laporan status',
        'batchSize'    => 'Pesan per putaran',
        'pauseSeconds' => 'Jeda antarpesan (detik)',
        'maxAttempts'  => 'Percobaan paling banyak',
    ],
];
