<?php

// Sidebar entries of the Pesan module (overhaul stage 14, D-158). Owned by the coordinator.
return [
    ['label' => 'Kirim Pesan', 'url' => 'admin/pesan', 'icon' => 'phone', 'permission' => 'pesan.kirim', 'group' => 'Pengumuman', 'order' => 30],
    ['label' => 'Riwayat Pesan', 'url' => 'admin/pesan/riwayat', 'icon' => 'inbox', 'permission' => 'pesan.kirim', 'group' => 'Pengumuman', 'order' => 40],
    ['label' => 'Templat Pesan', 'url' => 'admin/pengaturan/templat-pesan', 'icon' => 'pencil', 'permission' => 'pesan.atur', 'group' => 'Pengaturan', 'order' => 34],
    // Super Admin only: sistem.* is in no other role (D-157).
    ['label' => 'Layanan WhatsApp', 'url' => 'admin/pengaturan/layanan-whatsapp', 'icon' => 'phone', 'permission' => 'sistem.modul', 'group' => 'Pengaturan', 'order' => 97],
];
