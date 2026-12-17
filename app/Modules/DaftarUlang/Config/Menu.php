<?php

// Sidebar entries of the DaftarUlang module (overhaul stage 15, D-160). Owned by the coordinator.
return [
    ['label' => 'Daftar Ulang', 'url' => 'admin/daftar-ulang', 'icon' => 'clipboard', 'permission' => 'daftar-ulang.proses', 'group' => 'Daftar Ulang', 'order' => 10],
    ['label' => 'Data Daftar Ulang', 'url' => 'admin/daftar-ulang/data', 'icon' => 'list', 'permission' => 'daftar-ulang.view', 'group' => 'Daftar Ulang', 'order' => 20],
    ['label' => 'Wawancara', 'url' => 'admin/pengaturan/wawancara', 'icon' => 'cog', 'permission' => 'pengaturan.pendaftaran', 'group' => 'Pengaturan', 'order' => 40],
];
