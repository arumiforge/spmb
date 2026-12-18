<?php

declare(strict_types=1);

/**
 * Domains of a school (`/sekolah/{school}/domain` on the central hosts, D-166, D-220). Platform Admin screens are
 * Indonesian only and may use technical terms (CLAUDE.md); en/ar fall back to these lines.
 * Server messages use `:name` placeholders; page text uses `{0}` (filled by useT()).
 */
return [
    'title' => 'Domain',
    'description' => 'Alamat web :name, cek DNS dan tunnel, serta penghubung otomatis lewat Cloudflare.',
    'schools' => 'Sekolah',

    'fields' => [
        'host' => 'Nama domain',
    ],

    'hints' => [
        'host' => 'Tanpa https:// dan tanpa garis miring, misalnya spmb.namasekolah.sch.id.',
        'resolves' => 'Domain belum dikenali DNS. Pastikan domain sudah dibeli, aktif, dan nameserver-nya mengarah ke Cloudflare.',
        'cloudflareOff' => 'Dilewati: token, akun, atau tunnel Cloudflare belum diisi di pengaturan server.',
        'zone' => 'Domain ini belum ada di akun Cloudflare platform. Tambahkan domainnya ke akun yang sama dengan tunnel.',
        'afterZone' => 'Dilewati karena domain belum ada di akun Cloudflare.',
        'dns' => 'Belum ada CNAME ke :target. Tekan "Hubungkan lewat Cloudflare" atau buat CNAME itu sendiri (proxied).',
        'dnsNotProxied' => 'CNAME sudah ke tunnel, tetapi proxy Cloudflare (awan oranye) masih mati. Nyalakan proxy-nya.',
        'ingress' => 'Tunnel belum meneruskan domain ini ke aplikasi. Tekan "Hubungkan lewat Cloudflare" atau tambahkan public hostname di tunnel.',
        'afterResolves' => 'Dilewati karena domain belum dikenali DNS.',
        'httpsUnreachable' => 'Domain tidak menjawab lewat HTTPS. Tunggu beberapa menit setelah DNS diubah, lalu periksa lagi.',
        'httpsStatus' => 'Domain menjawab dengan kode :status, bukan halaman aplikasi.',
        'afterHttps' => 'Dilewati karena HTTPS belum menjawab.',
        'schoolMissing' => 'Domain menjawab, tetapi tidak dikenal sebagai sekolah. Periksa apakah tunnel mengarah ke aplikasi SPMB yang benar.',
        'schoolOther' => 'Domain menjawab sebagai sekolah lain atau aplikasi lain. Periksa tunnel dan daftar domain sekolah.',
    ],

    'items' => [
        'resolves' => 'Domain terdaftar dan dikenali DNS',
        'zone' => 'Domain ada di akun Cloudflare',
        'dns' => 'DNS mengarah ke tunnel',
        'ingress' => 'Tunnel meneruskan domain ke aplikasi',
        'https' => 'HTTPS menjawab',
        'school' => 'Domain menjawab sebagai sekolah ini',
    ],

    'states' => [
        'ok' => 'Beres',
        'failed' => 'Bermasalah',
        'skipped' => 'Dilewati',
        'pending' => 'Belum diperiksa',
    ],

    'status' => [
        'pending' => 'Belum diperiksa',
        'ok' => 'Berjalan',
        'failed' => 'Bermasalah',
    ],

    'validation' => [
        'hostRequired' => 'Isi nama domain.',
        'hostFormat' => 'Periksa lagi penulisan domain, misalnya spmb.namasekolah.sch.id.',
        'hostTaken' => 'Domain ini sudah dipakai sekolah lain atau sudah ada di daftar.',
        'hostCentral' => 'Domain ini dipakai portal pusat, tidak bisa untuk sekolah.',
    ],

    // Flash messages (server).
    'flash' => [
        'added' => 'Domain :host sudah ditambahkan. Hubungkan lewat Cloudflare atau atur DNS-nya, lalu periksa.',
        'checkOk' => 'Domain :host sudah berjalan.',
        'checkFailed' => 'Domain :host masih bermasalah. Lihat daftar periksa di bawah.',
        'connectFailed' => 'Domain :host belum terhubung: :reason',
        'primary' => 'Domain :host sekarang jadi domain utama.',
        'primaryKept' => 'Domain utama :host tidak bisa dihapus. Jadikan domain lain sebagai utama dulu.',
        'removed' => 'Domain :host sudah dihapus dari sekolah ini. Catatan DNS dan aturan tunnel di Cloudflare tidak ikut dihapus.',
    ],

    // Log lines of DomainConnector (screen and provisioning log).
    'connector' => [
        'manual' => 'Cloudflare belum diatur untuk platform: DNS dan tunnel untuk :host perlu diatur sendiri.',
        'done' => 'Cloudflare untuk :host: CNAME :dns, aturan tunnel :ingress.',
        'actions' => [
            'created' => 'dibuat',
            'updated' => 'diperbarui',
            'unchanged' => 'sudah ada',
        ],
    ],

    'errors' => [
        'notConfigured' => 'Token, akun, atau tunnel Cloudflare belum diisi.',
        'unreachable' => 'Cloudflare tidak bisa dihubungi. Coba lagi beberapa menit lagi.',
        'forbidden' => 'Token Cloudflare ditolak atau kurang izin (perlu Zone DNS Edit dan Cloudflare Tunnel Edit).',
        'refused' => 'Cloudflare menolak permintaan (:reason).',
        'zoneMissing' => 'Domain :host belum ada di akun Cloudflare platform.',
        'recordInTheWay' => 'Sudah ada catatan :type untuk :host. Hapus dulu di Cloudflare, lalu hubungkan lagi.',
        'tunnelLocal' => 'Tunnel diatur lewat file di server, bukan dari dasbor Cloudflare, jadi tidak bisa diubah otomatis.',
        'noOrigin' => 'Alamat aplikasi di tunnel tidak ditemukan. Isi CLOUDFLARE_TUNNEL_ORIGIN atau tambahkan domain pusat ke tunnel.',
    ],

    // Page text.
    'page' => [
        'primary' => 'Utama',
        'lastChecked' => 'Terakhir diperiksa {0}',
        'neverChecked' => 'Belum pernah diperiksa',
        'checkNow' => 'Periksa sekarang',
        'connect' => 'Hubungkan lewat Cloudflare',
        'connectTitle' => 'Hubungkan {0} lewat Cloudflare?',
        'connectDescription' => 'SPMB akan membuat CNAME {0} ke tunnel dan menambah aturan tunnel untuk domain ini. Catatan lain tidak diubah.',
        'makePrimary' => 'Jadikan utama',
        'makePrimaryTitle' => 'Jadikan {0} domain utama?',
        'makePrimaryDescription' => 'Tautan di email, PDF, dan kode QR akan memakai domain ini.',
        'remove' => 'Hapus',
        'removeTitle' => 'Hapus domain {0}?',
        'removeDescription' => 'Sekolah tidak bisa dibuka lagi lewat domain ini. Catatan DNS di Cloudflare tetap ada.',
        'checklist' => 'Daftar periksa',
        'history' => 'Riwayat pemeriksaan',
        'historyOk' => 'Semua beres',
        'historyFailed' => 'Bermasalah: {0}',
        'noHistory' => 'Belum ada riwayat.',
        'emptyTitle' => 'Belum ada domain',
        'emptyDescription' => 'Tambahkan domain milik sekolah. Domain harus ada di akun Cloudflare yang sama dengan tunnel.',
        'add' => 'Tambah domain',
        'addSubmit' => 'Tambahkan',
        'cloudflareTitle' => 'Cloudflare',
        'cloudflareOn' => 'Cloudflare sudah diatur. Domain bisa dihubungkan otomatis.',
        'cloudflareOff' => 'Cloudflare belum diatur, jadi DNS dan tunnel perlu diatur sendiri di dasbor Cloudflare.',
        'manualSteps' => 'Cara manual: di tunnel, tambahkan public hostname untuk domain sekolah ke alamat aplikasi; lalu buat CNAME (proxied) ke {0}.',
        'manualStepsNoTunnel' => 'Cara manual: di tunnel, tambahkan public hostname untuk domain sekolah ke alamat aplikasi; Cloudflare membuat CNAME-nya sendiri.',
        'proof' => 'Pemeriksaan "sekolah ini" membuka {0} di domain sekolah.',
        'backToSchool' => 'Kembali ke {0}',
    ],
];
