import { type InertiaPage, pageObject, sharedProps } from '@/test/inertia';

import type { AsistenProps, SiteChrome } from './types';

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

/** The `asisten` prop as the Asisten module sends it, with the Indonesian texts. */
export function asistenProps(overrides: Partial<AsistenProps> = {}): AsistenProps {
    return {
        askUrl: '/asisten/tanya',
        choiceUrl: '/asisten/pilihan',
        greeting: 'Halo! Ada yang bisa dibantu?',
        picture: null,
        choices: [
            { id: 'jadwal', kind: 'page', label: 'Jadwal', url: '/jadwal' },
            { id: 'biaya', kind: 'answer', label: 'Biaya', url: null },
            { id: 'panitia', kind: 'whatsapp', label: 'Hubungi panitia', url: 'https://wa.me/6281200000000' },
        ],
        whatsappUrl: 'https://wa.me/6281200000000',
        maxLength: 60,
        texts: {
            title: 'Tanya Asisten',
            close: 'Tutup Tanya Asisten',
            openFailed: 'Tanya Asisten belum bisa dibuka. Periksa sambungan internet Anda, lalu coba lagi.',
            automatic: 'Dijawab otomatis',
            notice: 'Asisten ini menjawab otomatis dan bisa keliru. Jangan tulis NIK, nomor KK, nomor telepon, atau data pribadi lain.',
            choicesTitle: 'Pilihan cepat',
            inputLabel: 'Tulis pertanyaan Anda',
            placeholder: 'Contoh: apa syaratnya?',
            send: 'Kirim',
            sending: 'Sedang mencari jawaban…',
            charsLeft: 'Sisa {count} huruf.',
            you: 'Anda',
            assistant: 'Asisten',
            source: 'Dari Tanya Jawab:',
            openSource: 'Buka di halaman Tanya Jawab',
            related: 'Pertanyaan yang mirip',
            askAi: 'Bukan jawaban ini? Tanya AI',
            aiLabel: 'Dijawab oleh AI. Untuk hal penting, pastikan lagi ke panitia.',
            whatsapp: 'Tanya panitia lewat WhatsApp',
            newTab: '(terbuka di tab baru)',
            masked: 'Nomor panjang dan alamat email disembunyikan demi keamanan Anda.',
            tooFast: 'Pertanyaan terlalu cepat. Tunggu sebentar, lalu coba lagi.',
            tooShort: 'Tulis pertanyaan Anda dulu, lalu kirim.',
            tooLong: 'Pertanyaan terlalu panjang. Tulis lebih singkat, paling banyak {max} huruf.',
            failed: 'Jawaban belum bisa dimuat. Periksa sambungan internet Anda, lalu coba lagi.',
            off: 'Tanya Asisten sedang tidak bisa dipakai. Silakan tanya panitia.',
            retry: 'Coba lagi',
            clear: 'Hapus percakapan',
        },
        ...overrides,
    };
}
