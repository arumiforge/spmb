<?php

/** Shown on the Fitur page (Pengaturan → Fitur). */
return [
    'label'       => 'Pengumuman dan Hasil Seleksi',
    'description' => 'Pengumuman umum di website, hasil seleksi per calon murid, persetujuan sebelum terbit, dan jadwal terbit.',
    'icon'        => 'megaphone',
    // Modules that must be on for this one to work (ModuleRegistry::isEnabled).
    'requires' => ['Pendaftaran'],
];
