import { type InertiaPage, pageObject, sharedProps } from '@/test/inertia';

import type { SiteChrome } from './types';

/** Test data for the public shell: a full `site` prop as the website module will send it. */
export function siteChrome(overrides: Partial<SiteChrome> = {}): SiteChrome {
    return {
        nav: [
            { label: 'Beranda', url: '/', icon: 'home-01', active: true },
            { label: 'Persyaratan', url: '/persyaratan', icon: 'clipboard', active: false },
        ],
        register: { label: 'Daftar', url: '/daftar' },
        logoWide: null,
        motto: 'Berilmu dan berakhlak',
        tagline: 'Sistem Penerimaan Murid Baru (SPMB)',
        social: [{ network: 'instagram', label: 'Instagram', url: 'https://instagram.com/sekolah' }],
        contact: {
            address: 'Jl. Contoh 1',
            phone: '0291 123',
            phoneHref: 'tel:0291123',
            whatsapp: '',
            whatsappUrl: '',
            email: 'info@sekolah.test',
        },
        footerLinks: [{ label: 'Panduan', href: '/panduan', external: false }],
        footerText: '',
        year: 2027,
        developedBy: 'Developed by : Mr. F',
        partner: null,
        ticker: null,
        popup: null,
        visitors: null,
        ...overrides,
    };
}

/** Labels of the App and Publik groups the public shell reads. */
export const publicTranslations = {
    App: {
        staffLogin: 'Masuk Petugas',
        openMenu: 'Buka menu',
        menu: 'Menu',
        contactTitle: 'Kontak sekolah',
        languageLabel: 'Bahasa',
        publicNavLabel: 'Menu utama',
        footerRights: 'Hak cipta dilindungi.',
    },
    Publik: {
        news: {
            region: 'Berita singkat',
            pause: 'Hentikan pergantian berita',
            play: 'Putar pergantian berita',
            next: 'Berita berikutnya',
        },
        popup: { close: 'Tutup' },
    },
};

export function publicPage(
    component: string,
    site: SiteChrome | null = siteChrome(),
    locale: 'id' | 'ar' = 'id',
    url = '/baru',
): InertiaPage {
    return pageObject(
        component,
        {
            ...sharedProps({
                locale,
                languages: [
                    { code: 'id', name: 'Bahasa Indonesia', label: 'ID', dir: 'ltr', url: '/baru' },
                    { code: 'ar', name: 'العربية', label: 'العربية', dir: 'rtl', url: '/ar/baru' },
                ],
                features: ['Situs'],
                t: publicTranslations,
            }),
            ...(site ? { site } : {}),
        },
        url,
    );
}
