import { screen } from '@testing-library/react';
import { beforeEach, describe, expect, it } from 'vitest';

import { publicTranslations } from '@/components/public/fixtures';
import { renderPage, sharedProps } from '@/test/inertia';
import type { SharedProps } from '@/types';

import Periksa, { type PeriksaProps } from './Periksa';

const valid: PeriksaProps = {
    title: 'Pemeriksaan Kartu',
    state: 'valid',
    school: 'Sekolah Contoh',
    card: { number: 'PMB-2027-0001', name: 'Budi Santoso', classType: 'Reguler', wave: 'Gelombang 1' },
    staffUrl: null,
};

function show(
    locale: SharedProps['locale'],
    props: Partial<PeriksaProps> = {},
    t: SharedProps['t'] = publicTranslations,
) {
    const url = locale === 'id' ? '/kartu/abc' : `/${locale}/kartu/abc`;

    return renderPage('Kartu/Periksa', Periksa, { ...sharedProps({ locale, t }), ...valid, ...props }, url);
}

describe('Kartu/Periksa', () => {
    beforeEach(() => {
        document.documentElement.removeAttribute('dir');
        document.documentElement.removeAttribute('lang');
    });

    it('shows a valid card with only the number, name, class and wave', async () => {
        await show('id');

        expect(screen.getByTestId('kartu-periksa')).toHaveAttribute('data-state', 'valid');
        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent('Kartu sah');
        expect(screen.getByText('Kartu ini terdaftar di sistem pendaftaran Sekolah Contoh.')).toBeInTheDocument();
        expect(screen.getByTestId('kartu-periksa-nomor')).toHaveTextContent('PMB-2027-0001');
        expect(screen.getByText('Budi Santoso')).toBeInTheDocument();
        expect(screen.getByText('Reguler')).toBeInTheDocument();
        expect(screen.getByText('Gelombang 1')).toBeInTheDocument();
        expect(screen.queryByTestId('kartu-periksa-staf')).not.toBeInTheDocument();
    });

    it('says a cancelled registration is cancelled', async () => {
        await show('id', { state: 'cancelled' });

        expect(screen.getByTestId('kartu-periksa')).toHaveAttribute('data-state', 'cancelled');
        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent('Pendaftaran dibatalkan');
    });

    it('gives one neutral answer for a replaced or unknown card, without details', async () => {
        await show('id', { state: 'invalid', card: null });

        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent('Kartu tidak berlaku');
        expect(screen.queryByTestId('kartu-periksa-data')).not.toBeInTheDocument();
    });

    it('links staff to the registration when the server sends the link', async () => {
        await show('id', { staffUrl: '/pendaftar/7' });

        expect(screen.getByTestId('kartu-periksa-staf')).toHaveAttribute('href', '/pendaftar/7');
    });

    it('reads right to left in Arabic and keeps the number left to right', async () => {
        await show('ar', {}, { ...publicTranslations, KartuPeriksa: { validTitle: 'البطاقة صالحة' } });

        expect(document.documentElement).toHaveAttribute('dir', 'rtl');
        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent('البطاقة صالحة');
        expect(screen.getByTestId('kartu-periksa-nomor')).toHaveAttribute('dir', 'ltr');
    });
});
