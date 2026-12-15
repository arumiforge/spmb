<?php

// Sidebar entries of the Pengumuman module (overhaul stage 13, D-156). Owned by the coordinator.
return [
    ['label' => 'Pengumuman', 'url' => 'admin/pengumuman', 'icon' => 'megaphone', 'permission' => 'pengumuman.kelola', 'group' => 'Pengumuman', 'order' => 10],
    ['label' => 'Hasil Seleksi', 'url' => 'admin/hasil-seleksi', 'icon' => 'check', 'permission' => 'pengumuman.kelola', 'group' => 'Pengumuman', 'order' => 20],
    ['label' => 'Hasil Seleksi', 'url' => 'admin/pengaturan/hasil-seleksi', 'icon' => 'cog', 'permission' => 'pengumuman.setujui', 'group' => 'Pengaturan', 'order' => 30],
];
