import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';

import CekStatus from './CekStatus';
import { cekStatusProps } from './cek-status/test-fixtures';

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown>, flash: {} as Record<string, unknown> }));
const router = vi.hoisted(() => ({ post: vi.fn(), on: vi.fn(() => () => {}) }));

vi.mock('@inertiajs/react', () => ({ usePage: () => page, router, Head: () => null }));

describe('CekStatus page', () => {
    beforeEach(() => {
        page.props = cekStatusProps() as unknown as Record<string, unknown>;
        page.flash = {};
        router.post.mockClear();
    });

    it('checks both fields in the browser before posting', async () => {
        const user = userEvent.setup();
        render(<CekStatus />);

        expect(screen.getByText('Contoh: SPMB-2027-1-0012')).toBeInTheDocument();
        await user.click(screen.getByTestId('cek-status-submit'));

        expect(screen.getByText('Tulis nomor pendaftaran.')).toBeInTheDocument();
        expect(screen.getByText('Pilih tanggal lahir calon murid.')).toBeInTheDocument();
        expect(router.post).not.toHaveBeenCalled();
    });

    it('posts the cleaned number and the birth date', async () => {
        const user = userEvent.setup();
        render(<CekStatus />);

        await user.type(screen.getByTestId('cek-status-number'), ' spmb-2027-1-0001 ');
        await user.type(screen.getByTestId('cek-status-birth'), '2014-02-03');
        await user.click(screen.getByTestId('cek-status-submit'));

        expect(router.post).toHaveBeenCalledWith(
            '/cek-status',
            { number: 'SPMB-2027-1-0001', birth_date: '2014-02-03' },
            expect.objectContaining({ forceFormData: true }),
        );
    });

    it('shows the one server message without saying which field was wrong', () => {
        page.flash = { check_error: 'Nomor pendaftaran atau tanggal lahir tidak cocok.' };
        render(<CekStatus />);

        expect(screen.getByTestId('cek-status-error')).toHaveTextContent(
            'Nomor pendaftaran atau tanggal lahir tidak cocok.',
        );
    });
});
