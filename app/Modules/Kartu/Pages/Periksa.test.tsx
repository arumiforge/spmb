import { render, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';

import { sharedProps } from '@/components/admin/test-props';
import { siteChrome } from '@/components/public/fixtures';
import { translations } from '../../Pendaftaran/Pages/cek-status/test-fixtures';

import Periksa from './Periksa';
import { cardFacts, type PeriksaProps } from './periksa';

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown>, flash: {} }));

vi.mock('@inertiajs/react', () => ({ usePage: () => page, router: { on: vi.fn(() => () => {}) }, Head: () => null }));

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
});
