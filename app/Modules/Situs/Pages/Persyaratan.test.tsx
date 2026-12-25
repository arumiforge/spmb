import { screen, within } from '@testing-library/react';
import { beforeEach, describe, expect, it } from 'vitest';

import { publicTranslations, siteChrome } from '@/components/public/fixtures';
import type { SiteChrome } from '@/components/public/types';
import { renderPage, sharedProps } from '@/test/inertia';
import type { SharedProps } from '@/types';

import Persyaratan, { type PersyaratanProps } from './Persyaratan';

type Data = App.Modules.Situs.Data.PersyaratanData;

/** The lines of lang/id/SitusPersyaratan.php the page reads (the server sends them in the `t` prop). */
const texts = {
    title: 'Persyaratan pendaftaran',
    lead: 'Siapkan hal-hal berikut sebelum mendaftar.',
    classes: { title: 'Kelas yang dibuka', lead: 'Pilih satu kelas.', empty: 'Daftar kelas belum diumumkan.' },
    statements: {
        title: 'Pernyataan yang disetujui',
        lead: 'Anda akan diminta menyetujui pernyataan berikut.',
        forClass: 'Khusus {class}',
        required: 'Wajib',
        optional: 'Pilihan',
    },
    documents: {
        title: 'Berkas yang disiapkan',
        lead: 'Berkas bertanda "Wajib" harus ada.',
        upload: { title: 'Diunggah saat mendaftar', text: 'Unggah di formulir.' },
        paper: { title: 'Dibawa ke sekolah', text: 'Bawa dalam bentuk kertas.' },
        required: 'Wajib',
        optional: 'Bila ada',
        reregistration: 'Saat daftar ulang',
        formats: 'Jenis berkas {formats}, paling besar {size}',
        example: 'Lihat contoh',
        empty: 'Daftar berkas belum diumumkan.',
    },
    steps: {
        title: 'Langkah pendaftaran',
        lead: 'Inilah urutannya.',
        registration: { title: 'Isi formulir', text: 'Isi data.' },
        documents: { title: 'Pemeriksaan berkas', text: 'Panitia memeriksa.' },
        announcement: { title: 'Pengumuman', text: 'Sekolah mengumumkan.' },
    },
    actions: { title: 'Sudah siap?', text: 'Mulai mendaftar.', schedule: 'Lihat jadwal', qna: 'Baca tanya jawab' },
    size: { kb: '{size} KB', mb: '{size} MB' },
};

const full: Data = {
    intro: null,
    classes: [
        { code: 1, name: 'Reguler', description: 'Kelas umum', statements: [] },
        { code: 2, name: 'Tahfidz', description: null, statements: [{ text: 'Siap menghafal', required: false }] },
    ],
    statements: [{ text: 'Mengikuti tata tertib', required: true }],
    documents: [
        {
            code: 'kk',
            name: 'Kartu Keluarga',
            description: null,
            required: true,
            kind: 'upload',
            due: 'registration',
            extensions: ['jpg', 'pdf'],
            maxSizeKb: 1536,
            exampleUrl: '/contoh/kk',
            exampleLabel: null,
        },
        {
            code: 'ijazah',
            name: 'Ijazah',
            description: 'Fotokopi dilegalisir',
            required: false,
            kind: 'paper',
            due: 'reregistration',
            extensions: [],
            maxSizeKb: 2048,
            exampleUrl: null,
            exampleLabel: null,
        },
    ],
    steps: ['registration', 'documents', 'announcement'],
};

const empty: Data = {
    intro: null,
    classes: [],
    statements: [],
    documents: [],
    steps: ['registration', 'announcement'],
};

function show(
    persyaratan: Data,
    {
        locale = 'id',
        site = siteChrome(),
        links = { schedule: '/jadwal', qna: null },
    }: { locale?: SharedProps['locale']; site?: SiteChrome; links?: PersyaratanProps['links'] } = {},
) {
    return renderPage(
        'Situs/Persyaratan',
        Persyaratan as never,
        {
            ...sharedProps({ locale, t: { ...publicTranslations, SitusPersyaratan: texts } }),
            site,
            persyaratan,
            links,
        },
        locale === 'id' ? '/persyaratan' : `/${locale}/persyaratan`,
    );
}

describe('Situs/Persyaratan', () => {
    beforeEach(() => {
        localStorage.clear();
        Object.defineProperty(window, 'matchMedia', {
            configurable: true,
            value: () => ({ matches: false, addEventListener() {}, removeEventListener() {} }),
        });
    });

    it('shows the introduction of the school instead of the standard text', async () => {
        await show({ ...full, intro: 'Siapkan berkas asli.' });

        expect(screen.getByTestId('page-intro')).toHaveTextContent('Siapkan berkas asli.');
    });

    it('lists classes, documents by kind, statements and numbered steps', async () => {
        await show(full);

        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent('Persyaratan pendaftaran');
        expect(screen.getByRole('heading', { name: 'Reguler' })).toBeInTheDocument();
        expect(screen.getByText('Kelas umum')).toBeInTheDocument();

        const uploads = document.querySelector<HTMLElement>('[data-group="upload"]')!;
        expect(within(uploads).getByText('Kartu Keluarga')).toBeInTheDocument();
        expect(within(uploads).getByText('Jenis berkas JPG, PDF, paling besar 1,5 MB')).toBeInTheDocument();
        expect(within(uploads).getByRole('link', { name: 'Lihat contoh' })).toHaveAttribute('href', '/contoh/kk');

        const paper = document.querySelector<HTMLElement>('[data-group="paper"]')!;
        expect(within(paper).getByText('Bila ada')).toBeInTheDocument();
        expect(within(paper).getByText('Saat daftar ulang')).toBeInTheDocument();
        expect(within(paper).queryByText(/Jenis berkas/)).not.toBeInTheDocument();

        expect(screen.getByText('Mengikuti tata tertib')).toBeInTheDocument();
        expect(screen.getByText('Khusus Tahfidz')).toBeInTheDocument();
        expect(screen.getByText('Pilihan')).toBeInTheDocument();

        const steps = within(screen.getByRole('region', { name: 'Langkah pendaftaran' })).getAllByRole('listitem');
        expect(steps.map((step) => step.querySelector('h3')?.textContent)).toEqual([
            'Isi formulir',
            'Pemeriksaan berkas',
            'Pengumuman',
        ]);
    });

    it('shows friendly notes while the school has not filled the lists in', async () => {
        await show(empty);

        expect(screen.getByText('Daftar kelas belum diumumkan.')).toBeInTheDocument();
        expect(screen.getByText('Daftar berkas belum diumumkan.')).toBeInTheDocument();
        expect(screen.queryByText('Pernyataan yang disetujui')).not.toBeInTheDocument();
    });

    it('offers to register and to read the schedule, and hides what the school does not show', async () => {
        await show(empty);

        const ready = screen.getByRole('region', { name: 'Sudah siap?' });
        expect(within(ready).getByRole('link', { name: 'Daftar' })).toHaveAttribute('href', '/daftar');
        expect(within(ready).getByRole('link', { name: 'Lihat jadwal' })).toHaveAttribute('href', '/jadwal');
        expect(within(ready).queryByRole('link', { name: 'Baca tanya jawab' })).not.toBeInTheDocument();
    });

    it('hides the closing block when nothing can be offered', async () => {
        await show(empty, { site: siteChrome({ register: null }), links: { schedule: null, qna: null } });

        expect(screen.queryByRole('region', { name: 'Sudah siap?' })).not.toBeInTheDocument();
    });

    it('reads right to left in Arabic and falls back to the Indonesian lines', async () => {
        await show(full, { locale: 'ar' });

        expect(document.documentElement).toHaveAttribute('dir', 'rtl');
        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent('Persyaratan pendaftaran');
    });
});
