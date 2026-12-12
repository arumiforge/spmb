/** Test data for the Tanya Jawab page (tests only). */
import { sharedProps } from '@/components/admin/test-props';
import { siteChrome } from '@/components/public/fixtures';
import type { SiteChrome } from '@/components/public/types';

import type { QuestionTopic, TanyaJawabProps } from '../situs/types';

/** A part of SitusPublik.php and App.php, enough for the tests to read real sentences. */
export const translations = {
    App: { home: 'Beranda', breadcrumb: 'Breadcrumb' },
    SitusPublik: {
        common: {
            seeRequirements: 'Lihat Persyaratan',
            seeSchedule: 'Lihat Jadwal',
            academicYear: 'Tahun Ajaran {0}',
            opensNewTab: '(membuka tab baru)',
        },
        home: { address: 'Alamat', phone: 'Telepon', whatsapp: 'WhatsApp panitia', email: 'Email' },
        tanyaJawab: {
            title: 'Tanya Jawab',
            intro: 'Jawaban atas pertanyaan yang sering diajukan orang tua dan calon murid.',
            topics: 'Topik',
            searchLabel: 'Cari pertanyaan',
            searchHint: 'Ketik kata, misalnya "biaya" atau "seragam"',
            searchFound: '{0} pertanyaan cocok.',
            searchNone: 'Belum ada pertanyaan yang cocok.',
            searchClear: 'Hapus pencarian',
            emptyTitle: 'Belum ada tanya jawab',
            emptyText: 'Panitia sedang menyiapkan jawaban.',
            moreTitle: 'Pertanyaan Anda belum terjawab?',
            moreText: 'Hubungi panitia pendaftaran.',
            noContact: 'Kontak panitia belum diisi.',
        },
    },
};

export function topics(): QuestionTopic[] {
    return [
        {
            slug: 'pendaftaran',
            topic: 'Pendaftaran',
            items: [
                {
                    id: 'pertanyaan-1',
                    question: 'Bagaimana cara mendaftar?',
                    html: '<p>Isi <a href="/daftar">formulir</a>.</p><ul><li>Siapkan berkas.</li></ul>',
                },
                { id: 'pertanyaan-2', question: 'Perlu membuat akun?', html: '<p>Tidak perlu.</p>' },
            ],
        },
        {
            slug: 'biaya',
            topic: 'Biaya',
            items: [
                {
                    id: 'pertanyaan-3',
                    question: 'Berapa biayanya?',
                    html: '<p>Biaya seragam dibayar saat daftar ulang.</p>',
                },
            ],
        },
    ];
}

export function tanyaJawabProps(
    overrides: Partial<TanyaJawabProps> = {},
    site: Partial<SiteChrome> = {},
): TanyaJawabProps {
    return {
        ...sharedProps({ t: translations, auth: { user: null } }),
        site: siteChrome(site),
        topics: topics(),
        academicYear: '2027/2028',
        map: { embedUrl: null, directionsUrl: null, title: 'Peta lokasi SMP Contoh' },
        links: {
            home: '/',
            register: '/daftar',
            checkStatus: '/cek-status',
            requirements: '/persyaratan',
            schedule: '/jadwal',
            qa: '/tanya-jawab',
            guide: '/panduan',
        },
        ...overrides,
    } as TanyaJawabProps;
}
