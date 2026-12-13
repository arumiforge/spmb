import { render, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';

import { sharedProps } from '@/components/admin/test-props';
import { siteChrome } from '@/components/public/fixtures';
import { translations } from '../../Pendaftaran/Pages/cek-status/test-fixtures';

import Periksa from './Periksa';
import { canRecordPresent, cardFacts, type PeriksaProps } from './periksa';

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown>, flash: {} }));

const post = vi.hoisted(() => vi.fn());

vi.mock('@inertiajs/react', () => ({
    usePage: () => page,
    router: { on: vi.fn(() => () => {}), post },
    Head: () => null,
}));

const check = (overrides: Partial<PeriksaProps['check']> = {}): PeriksaProps['check'] => ({
    state: 'valid',
    number: 'SPMB-2027-1-0001',
    name: 'Ahmad Fauzi',
    className: 'Kelas Reguler',
    wave: 'Gelombang 1',
    staffLink: null,
    ...overrides,
});

const props = (c: PeriksaProps['check']) =>
    ({
        ...sharedProps({ t: translations, auth: { user: null } }),
        site: siteChrome(),
        check: c,
        attendance: null,
        links: { home: '/' },
    }) as unknown as Record<string, unknown>;

describe('Kartu Periksa page', () => {
    beforeEach(() => {
        page.props = props(check());
    });

    it('lists only the filled-in facts', () => {
        expect(cardFacts(check({ wave: '-', className: null })).map((f) => f.key)).toEqual([
            'Kartu.number',
            'Kartu.name',
        ]);
    });

    it('says a valid card is genuine and shows its facts', () => {
        render(<Periksa />);

        expect(screen.getByText('Kartu ini asli')).toBeInTheDocument();
        expect(screen.getByText('Kelas Reguler')).toBeInTheDocument();
        expect(screen.queryByText('Buka data pendaftar')).not.toBeInTheDocument();
    });

    it('gives staff a link to the record', () => {
        page.props = props(check({ staffLink: '/admin/pendaftar/1' }));
        render(<Periksa />);

        expect(screen.getByText('Buka data pendaftar').closest('a')).toHaveAttribute('href', '/admin/pendaftar/1');
    });

    it('shows nothing about the applicant for an unknown code', () => {
        page.props = props(check({ state: 'invalid', number: null, name: null, className: null, wave: null }));
        render(<Periksa />);

        expect(screen.getByText('Kartu ini tidak berlaku')).toBeInTheDocument();
        expect(screen.getByText('Kode di kartu tidak kami kenali.')).toBeInTheDocument();
        expect(screen.queryByText('Ahmad Fauzi')).not.toBeInTheDocument();
    });

    it('offers Catat Hadir to attendance staff while the participant is not yet present', async () => {
        page.props = {
            ...props(check()),
            attendance: {
                session: 'Senin, 4 Januari 2027 · 08.00–09.30 · Ruang 1',
                status: 'pending',
                recordUrl: '/admin/tes/kehadiran/sesi/3/catat',
                rosterUrl: '/admin/tes/kehadiran/sesi/3?peserta=7',
                registrationId: 7,
            },
        };
        render(<Periksa />);

        screen.getByRole('button', { name: 'Kartu.recordPresent' }).click();
        expect(post).toHaveBeenCalledWith(
            '/admin/tes/kehadiran/sesi/3/catat',
            { registration_id: 7, status: 'present', pindai: '1' },
            expect.anything(),
        );
        expect(screen.getByText('Kartu.openRoster').closest('a')).toHaveAttribute(
            'href',
            '/admin/tes/kehadiran/sesi/3?peserta=7',
        );
    });

    it('records nothing twice and says when there is no seat', () => {
        expect(
            canRecordPresent({ session: 'x', status: 'present', recordUrl: '/r', rosterUrl: '/s', registrationId: 1 }),
        ).toBe(false);
        expect(canRecordPresent(null)).toBe(false);
        page.props = {
            ...props(check()),
            attendance: { session: null, status: null, recordUrl: null, rosterUrl: null, registrationId: 1 },
        };
        render(<Periksa />);

        expect(screen.getByText('Kartu.attendanceNoSeat')).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: 'Kartu.recordPresent' })).not.toBeInTheDocument();
    });
});
