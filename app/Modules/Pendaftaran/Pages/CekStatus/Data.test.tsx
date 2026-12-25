import { router } from '@inertiajs/react';
import { fireEvent, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { publicTranslations } from '@/components/public/fixtures';
import { renderPage, sharedProps } from '@/test/inertia';
import type { SharedProps } from '@/types';

import Data from './Data';

const row = {
    id: '7',
    name: 'Akta kelahiran',
    description: null,
    kind: 'upload',
    status: 'ditolak',
    statusLabel: 'Ditolak',
    note: 'Foto kurang jelas.',
    again: true,
    canUpload: true,
    extensions: ['pdf', 'jpg'],
    maxSizeKb: 100,
    formats: 'Jenis berkas: PDF, JPG. Paling besar 100 KB.',
    tooBig: 'Ukuran berkas terlalu besar. Paling besar 100 KB.',
    uploadUrl: '/cek-status/berkas/7',
};

const props = {
    title: 'Data pendaftaran',
    locale: 'id',
    registration: {
        number: 'PMB-2027-0001',
        name: 'Budi Santoso',
        class: 'Reguler',
        wave: 'Gelombang 1',
        year: '2027/2028',
        status: 'registered',
        statusLabel: 'Terdaftar',
        cancelled: false,
    },
    areas: [
        {
            key: 'progress',
            title: 'Status pendaftaran',
            status: { value: 'registered', label: 'Terdaftar' },
            documents: { value: 'incomplete', label: 'Belum lengkap' },
            verified: false,
            cancelled: false,
            message: 'Data Anda sedang menunggu diperiksa panitia.',
        },
        { key: 'documents', title: 'Berkas', empty: 'Tidak ada berkas.', rows: [row] },
        { key: 'schedule', title: 'Jadwal tes', empty: 'Belum dijadwalkan.', seat: null },
        { key: 'announcements', title: 'Pengumuman', empty: 'Belum ada pengumuman.', result: null, scores: null },
        {
            key: 'card',
            title: 'Kartu pendaftaran',
            available: true,
            url: '/cek-status/kartu',
            reason: null,
            download: 'Unduh kartu pendaftaran',
        },
    ],
    summary: [
        { key: 'full_name', label: 'Nama lengkap', value: 'Budi Santoso' },
        { key: 'nik', label: 'NIK', value: '••••••••••••0001' },
    ],
    newLink: null,
    actions: { edit: '/cek-status/ubah', newLink: '/cek-status/tautan-baru', signOut: '/cek-status/keluar' },
};

function show(
    locale: SharedProps['locale'] = 'id',
    overrides: Record<string, unknown> = {},
    t: SharedProps['t'] = publicTranslations,
) {
    const url = locale === 'id' ? '/cek-status/data' : `/${locale}/cek-status/data`;

    return renderPage(
        'Pendaftaran/CekStatus/Data',
        Data,
        { ...sharedProps({ locale, t }), ...props, ...overrides },
        url,
    );
}

describe('Pendaftaran/CekStatus/Data', () => {
    beforeEach(() => {
        document.documentElement.removeAttribute('dir');
        document.documentElement.removeAttribute('lang');
    });

    afterEach(() => {
        vi.restoreAllMocks();
    });

    it('shows the applicant, the areas in order, the card and the masked summary', async () => {
        await show();

        expect(screen.getByTestId('cek-status-name')).toHaveTextContent('Budi Santoso');
        expect(screen.getByTestId('cek-status-number-shown')).toHaveTextContent('PMB-2027-0001');
        const areas = screen.getByTestId('cek-status-areas');
        expect(
            Array.from(areas.querySelectorAll('[data-testid^="cek-status-area-"]')).map((area) =>
                area.getAttribute('data-testid'),
            ),
        ).toEqual([
            'cek-status-area-progress',
            'cek-status-area-documents',
            'cek-status-area-schedule',
            'cek-status-area-announcements',
            'cek-status-area-card',
        ]);
        expect(screen.getByTestId('cek-status-card')).toHaveAttribute('href', '/cek-status/kartu');
        expect(screen.getByTestId('cek-status-edit')).toHaveAttribute('href', '/cek-status/ubah');
        expect(within(screen.getByTestId('cek-status-summary')).getByText('••••••••••••0001')).toBeInTheDocument();
        expect(screen.getByTestId('cek-status-document-note-7')).toHaveTextContent('Foto kurang jelas.');
        expect(screen.queryByTestId('cek-status-new-link')).not.toBeInTheDocument();
    });

    it('says nothing is announced yet, then shows the result with its scores', async () => {
        const { unmount } = await show();
        expect(screen.getByTestId('cek-status-announcements-empty')).toHaveTextContent('Belum ada pengumuman.');
        expect(screen.queryByTestId('cek-status-result')).not.toBeInTheDocument();
        unmount();

        const result = {
            code: 'diterima',
            label: 'Diterima',
            placed: true,
            className: 'Reguler',
            note: null,
            nextNote: null,
            announcement: { title: 'Hasil 1', url: '/pengumuman/hasil-1', publishedOn: '10 Maret 2027' },
        };
        const scores = { rows: [{ name: 'Hitung', value: '80' }], total: null, weighted: null };
        await show('id', {
            areas: props.areas.map((area) => (area.key === 'announcements' ? { ...area, result, scores } : area)),
        });
        expect(screen.getByTestId('cek-status-result-label')).toHaveTextContent('Diterima');
        expect(screen.getByTestId('cek-status-scores')).toHaveTextContent('80');
        expect(screen.queryByTestId('cek-status-announcements-empty')).not.toBeInTheDocument();
    });

    it('says the test is not scheduled yet while there is no seat', async () => {
        await show();

        expect(screen.getByTestId('cek-status-schedule-empty')).toHaveTextContent('Belum dijadwalkan.');
        expect(screen.queryByTestId('cek-status-schedule')).not.toBeInTheDocument();
    });

    it('shows the day, time, room, place, status and instructions of the test seat', async () => {
        const seat = {
            date: '2027-07-05',
            dateLabel: 'Senin, 5 Juli 2027',
            time: '08.00–10.00',
            room: 'Ruang Contoh 1',
            location: 'Gedung Contoh, lantai 2',
            status: 'scheduled',
            statusLabel: 'Terjadwal',
            instructions: 'Bawa pensil 2B dan kartu pendaftaran.',
        };
        await show('id', {
            areas: props.areas.map((area) => (area.key === 'schedule' ? { ...area, seat } : area)),
        });

        expect(screen.queryByTestId('cek-status-schedule-empty')).not.toBeInTheDocument();
        expect(screen.getByTestId('cek-status-schedule-day')).toHaveTextContent('Senin, 5 Juli 2027');
        expect(screen.getByTestId('cek-status-schedule-time')).toHaveTextContent('08.00–10.00');
        expect(screen.getByTestId('cek-status-schedule-room')).toHaveTextContent('Ruang Contoh 1');
        expect(screen.getByTestId('cek-status-schedule-location')).toHaveTextContent('Gedung Contoh, lantai 2');
        expect(screen.getByTestId('cek-status-schedule-status')).toHaveTextContent('Terjadwal');
        expect(screen.getByTestId('cek-status-schedule-instructions')).toHaveTextContent('Bawa pensil 2B');
    });

    it('hides the edit button, the upload and the card link when the server sends none', async () => {
        await show('id', {
            areas: [
                props.areas[0],
                { ...props.areas[1], rows: [{ ...row, canUpload: false, uploadUrl: null, note: null }] },
                { ...props.areas[4], available: false, url: null, reason: 'Kartu pendaftaran belum tersedia.' },
            ],
            actions: { edit: null, newLink: null, signOut: null },
        });

        expect(screen.queryByTestId('cek-status-edit')).not.toBeInTheDocument();
        expect(screen.queryByTestId('cek-status-upload-7')).not.toBeInTheDocument();
        expect(screen.queryByTestId('cek-status-card')).not.toBeInTheDocument();
        expect(screen.getByText('Kartu pendaftaran belum tersedia.')).toBeInTheDocument();
        expect(screen.queryByTestId('cek-status-sign-out')).not.toBeInTheDocument();
    });

    it('sends a document with the page language and refuses a file that is too big', async () => {
        const post = vi.spyOn(router, 'post').mockImplementation(() => undefined);
        await show();

        await userEvent.click(screen.getByTestId('cek-status-upload-7'));
        const input = screen
            .getByTestId('cek-status-document-7')
            .querySelector('input[type="file"]') as HTMLInputElement;
        const big = new File([new Uint8Array(200 * 1024)], 'besar.pdf', { type: 'application/pdf' });
        fireEvent.change(input, { target: { files: [big] } });

        expect(await screen.findByText('Ukuran berkas terlalu besar. Paling besar 100 KB.')).toBeInTheDocument();
        expect(screen.getByTestId('cek-status-send-7')).toBeDisabled();

        const small = new File(['%PDF-1.4'], 'akta.pdf', { type: 'application/pdf' });
        fireEvent.change(input, { target: { files: [small] } });
        await userEvent.click(screen.getByTestId('cek-status-send-7'));

        expect(post).toHaveBeenCalledWith(
            '/cek-status/berkas/7',
            { file: small, locale: 'id' },
            expect.objectContaining({ forceFormData: true }),
        );
    });

    it('shows the new private link once and copies it', async () => {
        const writeText = vi.fn().mockResolvedValue(undefined);
        Object.assign(navigator, { clipboard: { writeText } });
        await show('id', { newLink: 'https://a.test/s/rahasia-baru' });

        expect(screen.getByTestId('cek-status-new-link')).toHaveTextContent('https://a.test/s/rahasia-baru');
        fireEvent.click(screen.getByRole('button', { name: 'Salin tautan' }));

        expect(writeText).toHaveBeenCalledWith('https://a.test/s/rahasia-baru');
        expect(await screen.findByText('Tautan sudah disalin.')).toBeInTheDocument();
    });

    it('asks for a new link and signs out by POST', async () => {
        const post = vi.spyOn(router, 'post').mockImplementation(() => undefined);
        await show();

        await userEvent.click(screen.getByTestId('cek-status-new-link-ask'));
        await userEvent.click(screen.getByTestId('cek-status-sign-out'));

        expect(post).toHaveBeenNthCalledWith(1, '/cek-status/tautan-baru');
        expect(post).toHaveBeenNthCalledWith(2, '/cek-status/keluar');
    });

    it('reads right to left in Arabic with the translations sent by the server', async () => {
        await show(
            'ar',
            { locale: 'ar' },
            {
                ...publicTranslations,
                PendaftaranStatusData: { page: { number: 'رقم التسجيل', signOut: 'خروج' } },
            },
        );

        expect(document.documentElement).toHaveAttribute('dir', 'rtl');
        expect(screen.getByText('رقم التسجيل', { exact: false })).toBeInTheDocument();
        expect(screen.getByTestId('cek-status-sign-out')).toHaveTextContent('خروج');
        expect(screen.getByTestId('cek-status-number-shown')).toHaveAttribute('dir', 'ltr');
    });
});
