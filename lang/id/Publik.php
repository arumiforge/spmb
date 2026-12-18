<?php

declare(strict_types=1);

/**
 * Texts of the React public website (PublicLayout and the pages in it, D-142). Shared labels stay in App;
 * the ticker and popup labels repeat Situs.news* and Situs.popup* so public pages do not load the whole
 * Situs file (mostly admin texts). Friendly Indonesian, see the spmb-copy skill.
 */
return [
    'news' => [
        'label' => 'Info',
        'region' => 'Berita singkat',
        'prev' => 'Berita sebelumnya',
        'next' => 'Berita berikutnya',
        'pause' => 'Hentikan pergantian berita',
        'play' => 'Putar pergantian berita',
        'newTab' => '(membuka tab baru)',
    ],
    'popup' => [
        'close' => 'Tutup',
        'closeLabel' => 'Tutup pengumuman',
        'download' => 'Unduh lampiran',
        'preview' => 'Pratinjau: popup ini hanya Anda yang lihat. Pengunjung melihatnya sesuai pengaturan.',
    ],
];
