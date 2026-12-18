import { fireEvent, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import { publicTranslations } from '@/components/public/fixtures';
import { renderPage, sharedProps } from '@/test/inertia';
import type { SharedProps } from '@/types';

import Selesai from './Selesai';

const sent = {
    title: 'Pendaftaran terkirim',
    registration: { number: 'PMB-2027-0001', name: 'Budi Santoso', class: 'Reguler', wave: 'Gelombang 1' },
    accessLink: 'https://a.test/tautan/rahasia',
    duplicateHint: null,
    nextSteps: [
        { key: 'documents', title: 'Pemeriksaan berkas', text: 'Panitia memeriksa berkas Anda.' },
        { key: 'announcement', title: 'Pengumuman', text: 'Hasil seleksi diumumkan.' },
    ],
    statusUrl: null,
    homeUrl: '/',
};

function show(
    locale: SharedProps['locale'],
    props: Record<string, unknown> = sent,
    t: SharedProps['t'] = publicTranslations,
) {
    const url = locale === 'id' ? '/daftar/selesai' : `/${locale}/daftar/selesai`;

    return renderPage('Pendaftaran/Selesai', Selesai, { ...sharedProps({ locale, t }), ...props }, url);
}

describe('Pendaftaran/Selesai', () => {
    beforeEach(() => {
        document.documentElement.removeAttribute('dir');
        document.documentElement.removeAttribute('lang');
    });

    it('shows the number, the details, the private link and the next steps', async () => {
        await show('id');

        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent('Pendaftaran berhasil dikirim');
        expect(screen.getByTestId('daftar-selesai-number')).toHaveTextContent('PMB-2027-0001');
        expect(screen.getByTestId('daftar-selesai-name')).toHaveTextContent('Budi Santoso');
        expect(screen.getByTestId('daftar-selesai-link')).toHaveAttribute('href', 'https://a.test/tautan/rahasia');
        expect(screen.getByTestId('daftar-selesai-steps').querySelectorAll('li')).toHaveLength(2);
        expect(screen.queryByTestId('daftar-selesai-cek-status')).not.toBeInTheDocument();
        expect(document.documentElement).toHaveAttribute('dir', 'ltr');
    });

    it('copies the private link', async () => {
        const writeText = vi.fn().mockResolvedValue(undefined);
        Object.assign(navigator, { clipboard: { writeText } });
        await show('id');

        fireEvent.click(screen.getByRole('button', { name: 'Salin tautan' }));

        expect(writeText).toHaveBeenCalledWith('https://a.test/tautan/rahasia');
        expect(await screen.findByText('Tautan sudah disalin.')).toBeInTheDocument();
    });

    it('says the registration was already sent on a reload, with Cek Status when it exists', async () => {
        await show('id', { ...sent, registration: null, accessLink: null, nextSteps: [], statusUrl: '/cek-status' });

        expect(screen.getByTestId('daftar-selesai-terkirim')).toHaveTextContent('Pendaftaran sudah terkirim');
        expect(screen.queryByTestId('daftar-selesai-number')).not.toBeInTheDocument();
        expect(screen.queryByTestId('daftar-selesai-link')).not.toBeInTheDocument();
        expect(screen.getByTestId('daftar-selesai-cek-status')).toHaveAttribute('href', '/cek-status');
    });

    it('reads right to left in Arabic with the translations sent by the server', async () => {
        await show('ar', sent, {
            ...publicTranslations,
            PendaftaranKirim: { page: { heading: 'تم إرسال التسجيل بنجاح', number: 'رقم التسجيل' } },
        });

        expect(document.documentElement).toHaveAttribute('dir', 'rtl');
        expect(document.documentElement).toHaveAttribute('lang', 'ar');
        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent('تم إرسال التسجيل بنجاح');
        expect(screen.getByText('رقم التسجيل')).toBeInTheDocument();
        // The number stays left to right inside the Arabic page.
        expect(screen.getByTestId('daftar-selesai-number')).toHaveAttribute('dir', 'ltr');
    });

    it('shows the neutral duplicate hint when the server sends one', async () => {
        await show('en', { ...sent, duplicateHint: 'Already registered? Use Check status.' });

        expect(screen.getByTestId('daftar-selesai-hint')).toHaveTextContent('Already registered? Use Check status.');
    });
});
