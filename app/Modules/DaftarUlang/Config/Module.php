<?php

/** Shown on the Fitur page (Pengaturan → Fitur). */
return [
    'label'       => 'Daftar Ulang dan Wawancara',
    'description' => 'Cari murid yang diterima lewat nomor atau kode QR, catat berkas asli, wawancara orang tua, konfirmasi daftar ulang, dan bukti daftar ulang.',
    'icon'        => 'clipboard',
    // Modules that must be on for this one to work (ModuleRegistry::isEnabled): only accepted children re-register.
    'requires' => ['Pendaftaran', 'Pengumuman'],
];
