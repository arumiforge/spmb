/** Test data for the guide pages (tests only). */
import { sharedProps } from '@/components/admin/test-props';
import { siteChrome } from '@/components/public/fixtures';

import type { GuideSection, PanduanIndexProps, PanduanShowProps } from './types';

/** A part of Panduan.php and App.php, enough for the tests to read real sentences. */
export const translations = {
    App: { home: 'Beranda', breadcrumb: 'Breadcrumb', opensNewTab: '(terbuka di tab baru)' },
    Panduan: {
        title: 'Panduan Penggunaan',
        intro: 'Pilih panduan yang Anda perlukan.',
        read: 'Baca panduan',
        contents: 'Daftar isi',
        otherGuides: 'Panduan lain',
        empty: 'Panduan untuk peran ini sedang disiapkan.',
        help: 'Masih bingung? Hubungi panitia di {0}.',
        searchLabel: 'Cari di panduan ini',
        searchHint: 'Ketik kata, misalnya "berkas" atau "kartu"',
        searchFound: '{n} bagian cocok. Bagian lain disembunyikan sementara.',
        searchNone: 'Tidak ada bagian yang cocok. Coba kata lain yang lebih pendek.',
        searchClear: 'Hapus pencarian',
    },
};

export function sections(): GuideSection[] {
    return [
        {
            id: 'persiapan',
            title: 'Persiapan sebelum mendaftar',
            html: '<ol><li>Surat keterangan dari SD/MI.</li><li>Pas foto.</li></ol><blockquote><p><strong>Tips:</strong> foto di tempat terang.</p></blockquote>',
        },
        {
            id: 'mendaftar-online',
            title: 'Mendaftar online',
            html: '<p>Buka <a href="/daftar">formulir pendaftaran</a> lalu isi datanya.</p><table><thead><tr><th>Langkah</th></tr></thead><tbody><tr><td>Data murid</td></tr></tbody></table>',
        },
        {
            id: 'kartu',
            title: 'Mencetak kartu',
            html: '<p>Unduh kartu di halaman <code>Cek Status</code>.</p>',
        },
    ];
}

export function showProps(overrides: Partial<PanduanShowProps> = {}): PanduanShowProps {
    return {
        ...sharedProps({ t: translations, auth: { user: null } }),
        site: siteChrome(),
        guide: {
            slug: 'calon-murid',
            title: 'Panduan Calon Murid dan Orang Tua',
            description: 'Cara mendaftar, mengunggah berkas, dan mencetak kartu.',
            intro: '<p>Panduan ini untuk orang tua.</p>',
            sections: sections(),
        },
        others: [],
        help: { whatsapp: '0812 3456 7890', url: 'https://wa.me/6281234567890' },
        links: { home: '/', index: null },
        ...overrides,
    } as PanduanShowProps;
}

export function indexProps(overrides: Partial<PanduanIndexProps> = {}): PanduanIndexProps {
    return {
        ...sharedProps({ t: translations, auth: { user: null } }),
        site: siteChrome(),
        guides: [
            {
                slug: 'calon-murid',
                title: 'Calon Murid dan Orang Tua',
                description: 'Cara mendaftar, mengunggah berkas, dan mencetak kartu.',
                url: '/panduan/calon-murid',
            },
            { slug: 'wali', title: 'Wali Murid', description: 'Setelah diterima.', url: '/panduan/wali' },
        ],
        links: { home: '/' },
        ...overrides,
    } as PanduanIndexProps;
}
