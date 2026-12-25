import { router } from '@inertiajs/react';
import { screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import { publicTranslations } from '@/components/public/fixtures';
import { renderPage, sharedProps } from '@/test/inertia';
import type { SharedProps } from '@/types';

import Periksa, { type CardAttendance, type PeriksaProps } from './Periksa';

const valid: PeriksaProps = {
    title: 'Pemeriksaan Kartu',
    state: 'valid',
    card: { number: 'PMB-2027-0001', name: 'Budi Santoso', classType: 'Reguler', wave: 'Gelombang 1' },
    staffUrl: null,
    attendance: null,
};

const seat: CardAttendance = {
    status: 'pending',
    session: { date: 'Rabu, 10 Maret 2027', time: '08.00–10.00', room: 'Ruang Melati', label: null },
    arrivedAt: null,
    recordUrl: '/admin/tes/kartu/abc/hadir',
    sessionUrl: '/admin/tes/kehadiran/sesi/3?peserta=7',
    scheduleUrl: null,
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
        expect(screen.queryByText(/undefined/)).not.toBeInTheDocument();
        expect(screen.queryByTestId('kartu-periksa-staf')).not.toBeInTheDocument();
        expect(screen.queryByTestId('kartu-periksa-kehadiran')).not.toBeInTheDocument();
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

    it('lets staff record the attendance with one button', async () => {
        const post = vi.spyOn(router, 'post').mockImplementation(() => undefined);
        await show('id', { attendance: seat });

        const part = screen.getByTestId('kartu-periksa-kehadiran');
        expect(part).toHaveTextContent('Rabu, 10 Maret 2027 · 08.00–10.00');
        expect(part).toHaveTextContent('Ruang Melati');
        expect(part).toHaveTextContent('Belum tercatat hadir.');
        expect(screen.getByTestId('kartu-periksa-sesi')).toHaveAttribute('href', seat.sessionUrl);
        expect(post).not.toHaveBeenCalled();

        await userEvent.click(screen.getByRole('button', { name: 'Catat Hadir' }));
        expect(post).toHaveBeenCalledOnce();
        expect(post.mock.calls[0]?.[0]).toBe('/admin/tes/kartu/abc/hadir');
        post.mockRestore();
    });

    it.each([
        ['present', 'Sudah tercatat hadir.', '08.05'],
        ['finished', 'Sudah selesai tes.', '08.05'],
    ] as const)('has no button when the applicant is %s', async (status, sentence, arrivedAt) => {
        await show('id', { attendance: { ...seat, status, arrivedAt, recordUrl: null } });

        expect(screen.getByText(sentence)).toBeInTheDocument();
        expect(screen.getByText('Datang pukul 08.05')).toBeInTheDocument();
        expect(screen.queryByTestId('kartu-periksa-catat')).not.toBeInTheDocument();
    });

    it('still offers the button for someone absent', async () => {
        await show('id', { attendance: { ...seat, status: 'absent' } });

        expect(screen.getByText('Tercatat tidak hadir.')).toBeInTheDocument();
        expect(screen.getByTestId('kartu-periksa-catat')).toBeEnabled();
    });

    it('links to the schedule when the applicant has no seat', async () => {
        const scheduleUrl = '/admin/pendaftar/7/tes';
        await show('id', {
            attendance: { ...seat, status: 'none', session: null, recordUrl: null, sessionUrl: null, scheduleUrl },
        });

        expect(screen.getByText('Belum dapat jadwal tes.')).toBeInTheDocument();
        expect(screen.getByTestId('kartu-periksa-jadwal')).toHaveAttribute('href', scheduleUrl);
        expect(screen.queryByTestId('kartu-periksa-catat')).not.toBeInTheDocument();
    });

    it('reads right to left in Arabic and keeps the number left to right', async () => {
        await show('ar', {}, { ...publicTranslations, KartuPeriksa: { validTitle: 'البطاقة صالحة' } });

        expect(document.documentElement).toHaveAttribute('dir', 'rtl');
        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent('البطاقة صالحة');
        expect(screen.getByTestId('kartu-periksa-nomor')).toHaveAttribute('dir', 'ltr');
    });
});
