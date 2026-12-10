import type { Page } from '@inertiajs/core';

import type { SiteChrome } from './types';

/** Test data for the public shell: a page object as PublicProps + SharedProps send it. */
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
        suggestion: null,
        asisten: null,
        ...overrides,
    };
}

export function publicPage(component: string, site: SiteChrome = siteChrome(), locale: 'id' | 'ar' = 'id'): Page {
    return {
        component,
        url: '/baru',
        version: 'v1',
        encryptHistory: false,
        clearHistory: false,
        flash: {},
        props: {
            auth: { user: null },
            can: [],
            menu: [],
            errors: {},
            school: { name: 'SMP Contoh', shortName: 'Contoh', tagline: 'SPMB', logo: null, primaryColor: '#2563EB' },
            locale,
            dir: locale === 'ar' ? 'rtl' : 'ltr',
            languages: [
                { code: 'id', name: 'Bahasa Indonesia', label: 'ID', dir: 'ltr', url: '/baru' },
                { code: 'ar', name: 'العربية', label: 'العربية', dir: 'rtl', url: '/ar/baru' },
            ],
            urls: {
                home: '/',
                dashboard: '/admin',
                profile: '/admin/profil',
                password: '/admin/profil/kata-sandi',
                login: '/masuk',
                logout: '/keluar',
            },
            features: ['Situs'],
            t: {
                App: {
                    staffLogin: 'Masuk Petugas',
                    openMenu: 'Buka menu',
                    menu: 'Menu',
                    contactTitle: 'Kontak sekolah',
                },
                Publik: {
                    news: {
                        region: 'Berita singkat',
                        pause: 'Hentikan pergantian berita',
                        play: 'Putar pergantian berita',
                        next: 'Berita berikutnya',
                    },
                    popup: { close: 'Tutup' },
                    beranda: { register: 'Daftar Sekarang', noteTitle: 'Tampilan baru sedang disiapkan' },
                },
            },
            site,
            oldHome: '/',
        },
    } as unknown as Page;
}
