import { fireEvent, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it } from 'vitest';

import { publicTranslations } from '@/components/public/fixtures';
import { renderPage, sharedProps } from '@/test/inertia';
import type { SharedProps } from '@/types';

import Masuk from './Masuk';

const base = {
    title: 'Cek Status Pendaftaran',
    turnstile: { required: false, site_key: null },
    expired: false,
    signedOut: false,
    old: { number: '' },
    links: { submit: '/cek-status/masuk', register: '/daftar' },
};

function show(
    locale: SharedProps['locale'],
    props: Record<string, unknown> = {},
    t: SharedProps['t'] = publicTranslations,
) {
    const url = locale === 'id' ? '/cek-status' : `/${locale}/cek-status`;

    return renderPage('Pendaftaran/CekStatus/Masuk', Masuk, { ...sharedProps({ locale, t }), ...base, ...props }, url);
}

describe('Pendaftaran/CekStatus/Masuk', () => {
    beforeEach(() => {
        document.documentElement.removeAttribute('dir');
        document.documentElement.removeAttribute('lang');
    });

    it('shows the form with the number, the date of birth and the register link', async () => {
        await show('id');

        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent('Cek Status Pendaftaran');
        expect(screen.getByTestId('cek-status-form')).toHaveAttribute('action', '/cek-status/masuk');
        expect(screen.getByTestId('cek-status-number')).toHaveAttribute('dir', 'ltr');
        expect(screen.getByTestId('cek-status-birth-date')).toHaveAttribute('type', 'date');
        expect(screen.getByTestId('cek-status-submit')).toHaveTextContent('Cek Status');
        expect(screen.getByTestId('cek-status-register')).toHaveAttribute('href', '/daftar');
        expect(screen.queryByTestId('cek-status-error')).not.toBeInTheDocument();
        expect(screen.queryByTestId('cek-status-expired')).not.toBeInTheDocument();
        expect(document.documentElement).toHaveAttribute('dir', 'ltr');
    });

    it('asks for both fields before sending', async () => {
        await show('id');

        fireEvent.click(screen.getByTestId('cek-status-submit'));

        expect(await screen.findByText('Isi nomor pendaftaran.')).toBeInTheDocument();
        expect(screen.getByText('Isi tanggal lahir calon murid.')).toBeInTheDocument();
        expect(screen.getByTestId('cek-status-number')).toHaveAttribute('aria-invalid', 'true');
    });

    it('shows the one message the server sends for a failed try and keeps the number', async () => {
        await show('id', {
            errors: { form: 'Data pendaftaran tidak ditemukan.' },
            old: { number: 'PMB-2027-0001' },
        });

        expect(screen.getByTestId('cek-status-error')).toHaveTextContent('Data pendaftaran tidak ditemukan.');
        expect(screen.getByTestId('cek-status-number')).toHaveValue('PMB-2027-0001');
    });

    it('shows a calm note when the access ran out, and one after signing out', async () => {
        await show('id', { expired: true });
        expect(screen.getByTestId('cek-status-expired')).toHaveTextContent('lama tidak dipakai');

        await show('id', { signedOut: true });
        expect(screen.getByTestId('cek-status-signed-out')).toHaveTextContent('sudah keluar');
    });

    it('hides the register link when registration is closed', async () => {
        await show('en', { links: { submit: '/cek-status/masuk', register: null } });

        expect(screen.queryByTestId('cek-status-register')).not.toBeInTheDocument();
    });

    it('reads right to left in Arabic with the translations sent by the server', async () => {
        await show(
            'ar',
            {},
            {
                ...publicTranslations,
                PendaftaranStatus: { page: { heading: 'التحقق من حالة التسجيل', submit: 'تحقق' } },
            },
        );

        expect(document.documentElement).toHaveAttribute('dir', 'rtl');
        expect(document.documentElement).toHaveAttribute('lang', 'ar');
        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent('التحقق من حالة التسجيل');
        expect(screen.getByTestId('cek-status-submit')).toHaveTextContent('تحقق');
        // The registration number stays left to right inside the Arabic page.
        expect(screen.getByTestId('cek-status-number')).toHaveAttribute('dir', 'ltr');
    });
});
