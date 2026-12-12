<?php

return [
    ['label' => 'Data Pendaftar', 'url' => 'admin/pendaftar', 'icon' => 'users', 'permission' => 'pendaftar.view', 'group' => 'Pendaftaran', 'order' => 10],
    ['label' => 'Formulir Cadangan', 'url' => 'admin/pendaftar/tambah', 'icon' => 'plus', 'permission' => 'pendaftar.create', 'group' => 'Pendaftaran', 'order' => 20],
    ['label' => 'Tahun Ajaran', 'url' => 'admin/pengaturan/tahun-ajaran', 'icon' => 'calendar-days', 'permission' => 'pengaturan.pendaftaran', 'group' => 'Pengaturan', 'order' => 11],
    ['label' => 'Kelas dan Pernyataan', 'url' => 'admin/pengaturan/kelas', 'icon' => 'graduation-cap', 'permission' => 'pengaturan.pendaftaran', 'group' => 'Pengaturan', 'order' => 12],
    ['label' => 'Gelombang', 'url' => 'admin/pengaturan/gelombang', 'icon' => 'calendar', 'permission' => 'pengaturan.pendaftaran', 'group' => 'Pengaturan', 'order' => 13],
    ['label' => 'Formulir dan Nomor', 'url' => 'admin/pengaturan/pendaftaran', 'icon' => 'list-checks', 'permission' => 'pengaturan.pendaftaran', 'group' => 'Pengaturan', 'order' => 14],
];
