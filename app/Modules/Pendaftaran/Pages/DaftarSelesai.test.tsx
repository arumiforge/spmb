import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';

import DaftarSelesai from './DaftarSelesai';
import { DRAFT_KEY } from './daftar/draft';
import { groupPaper } from './daftar/paper';
import { selesaiProps } from './daftar/test-fixtures';

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown>, flash: {} }));

vi.mock('@inertiajs/react', () => ({ usePage: () => page, router: { on: vi.fn(() => () => {}) }, Head: () => null }));

describe('DaftarSelesai page', () => {
    beforeEach(() => {
        page.props = selesaiProps() as unknown as Record<string, unknown>;
    });

    it('shows the number, the private link and the paper documents by due date', () => {
        render(<DaftarSelesai />);

        expect(screen.getByTestId('daftar-number')).toHaveTextContent('SPMB-2027-1-0001');
        expect(screen.getByTestId('daftar-link')).toHaveAttribute('href', 'https://spmb.test/status/abc123');
        expect(screen.getByText('Terima kasih. Data Ahmad Fauzi sudah kami terima.')).toBeInTheDocument();

        const now = screen.getByTestId('daftar-paper-registration');
        expect(now).toHaveTextContent('Bawa berkas berikut ke sekolah secepatnya:');
        expect(within(now).getByText('Rapor')).toBeInTheDocument();
        const later = screen.getByTestId('daftar-paper-reregistration');
        expect(within(later).getByText('Kartu Keluarga')).toBeInTheDocument();
        expect(within(later).getByText('Akta kelahiran')).toBeInTheDocument();
        expect(screen.getByText('Jadwal tes pemetaan akan diinformasikan.')).toBeInTheDocument();
    });

    it('leaves out the test notice and empty groups', () => {
        page.props = selesaiProps({ testPending: false, paperDocuments: [] }) as unknown as Record<string, unknown>;
        render(<DaftarSelesai />);

        expect(screen.queryByText('Jadwal tes pemetaan akan diinformasikan.')).not.toBeInTheDocument();
        expect(screen.queryByTestId('daftar-paper-registration')).not.toBeInTheDocument();
    });

    it('clears the browser draft and copies the number', async () => {
        const user = userEvent.setup();
        localStorage.setItem(DRAFT_KEY, '{}');
        const writeText = vi.fn(async () => {});
        Object.defineProperty(navigator, 'clipboard', { configurable: true, value: { writeText } });
        render(<DaftarSelesai />);

        expect(localStorage.getItem(DRAFT_KEY)).toBeNull();
        await user.click(screen.getByTestId('daftar-copy-number'));
        expect(writeText).toHaveBeenCalledWith('SPMB-2027-1-0001');
        expect(await screen.findByText('Sudah disalin')).toBeInTheDocument();
    });

    it('groups paper documents, registration first', () => {
        expect(
            groupPaper([
                { name: 'A', due: 'reregistration' },
                { name: 'B', due: 'registration' },
            ]),
        ).toEqual([
            { due: 'registration', names: ['B'] },
            { due: 'reregistration', names: ['A'] },
        ]);
    });
});
