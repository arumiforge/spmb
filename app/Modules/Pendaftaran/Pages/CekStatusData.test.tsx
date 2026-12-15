import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';

import CekStatusData from './CekStatusData';
import { admissionResult, dataProps } from './cek-status/test-fixtures';

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown>, flash: {} }));
const router = vi.hoisted(() => ({ post: vi.fn(), reload: vi.fn(), on: vi.fn(() => () => {}) }));

vi.mock('@inertiajs/react', () => ({ usePage: () => page, router, Head: () => null }));

describe('CekStatusData page', () => {
    beforeEach(() => {
        page.props = dataProps() as unknown as Record<string, unknown>;
        router.post.mockClear();
    });

    it('shows the applicant, the areas and the placeholders', () => {
        render(<CekStatusData />);

        expect(screen.getByTestId('cek-status-name')).toHaveTextContent('Halo, Ahmad Fauzi');
        expect(screen.getByTestId('cek-status-number-shown')).toHaveTextContent('SPMB-2027-1-0001');
        const areas = screen.getByTestId('cek-status-areas');
        expect(within(areas).getByText('Pendaftaran')).toBeInTheDocument();
        expect(within(areas).getByText('Hasil seleksi')).toBeInTheDocument();
        expect(within(areas).getByText('Belum diumumkan')).toBeInTheDocument();
        expect(screen.queryByTestId('cek-status-result')).not.toBeInTheDocument();
        expect(screen.getByTestId('cek-status-test')).toHaveTextContent('Jadwal tes akan diinformasikan.');
    });

    it('shows the scores only once they are announced', () => {
        const { unmount } = render(<CekStatusData />);
        expect(screen.queryByTestId('cek-status-scores')).not.toBeInTheDocument();
        unmount();

        page.props = dataProps({
            test: {
                schedule: null,
                pending: false,
                scores: {
                    components: [
                        { name: 'Akademik', kind: 'score', value: '87,25' },
                        { name: "Baca Al-Qur'an", kind: 'grade', value: 'Mumtaz' },
                    ],
                    total: '87,25',
                    weightedTotal: '87,25',
                    publishedAt: '10 Maret 2027',
                },
            },
        }) as unknown as Record<string, unknown>;
        render(<CekStatusData />);

        const scores = screen.getByTestId('cek-status-scores');
        expect(within(scores).getByText('Nilai tes')).toBeInTheDocument();
        expect(within(scores).getByText('Mumtaz')).toBeInTheDocument();
        expect(within(scores).getByText('Jumlah')).toBeInTheDocument();
        expect(scores.querySelector('[data-field="weighted"]')).toHaveTextContent('87,25');
        expect(scores).toHaveTextContent('Diumumkan 10 Maret 2027.');
        expect(scores).toHaveTextContent('Nilai tes bukan satu-satunya penentu hasil seleksi.');
    });

    it('shows the announced result with the class, the notes and the announcement link', () => {
        page.props = dataProps({ result: admissionResult() }) as unknown as Record<string, unknown>;
        render(<CekStatusData />);

        const card = screen.getByTestId('cek-status-result');
        expect(within(card).getByText('Diterima')).toBeInTheDocument();
        expect(within(card).getByText('Kelas Tahfidz')).toBeInTheDocument();
        expect(within(card).getByText('Selamat bergabung.')).toBeInTheDocument();
        expect(card).toHaveTextContent('Informasi daftar ulang akan diumumkan oleh panitia.');
        expect(card).toHaveTextContent('Diumumkan 20 Maret 2027.');
        expect(screen.getByTestId('cek-status-result-announcement')).toHaveAttribute(
            'href',
            '/pengumuman/hasil-seleksi-gelombang-1',
        );
    });

    it('shows a result without a class or notes plainly', () => {
        page.props = dataProps({
            result: admissionResult({
                outcome: 'cadangan',
                outcomeLabel: 'Cadangan',
                placed: false,
                className: null,
                note: null,
                resultNote: null,
            }),
        }) as unknown as Record<string, unknown>;
        render(<CekStatusData />);

        const card = screen.getByTestId('cek-status-result');
        expect(within(card).getByText('Cadangan')).toBeInTheDocument();
        expect(within(card).queryByText('Diterima di kelas')).not.toBeInTheDocument();
        expect(card.querySelector('[data-field="note"]')).toBeNull();
        expect(card.querySelector('[data-field="result-note"]')).toBeNull();
    });

    it('offers a new upload only where the committee asked for one', () => {
        render(<CekStatusData />);

        const replace = screen.getByTestId('cek-status-doc-2');
        expect(within(replace).getByText('Perlu diganti')).toBeInTheDocument();
        expect(within(replace).getByText('Catatan panitia: Foto buram')).toBeInTheDocument();
        expect(screen.getByTestId('cek-status-file-2')).toBeInTheDocument();
        expect(screen.queryByTestId('cek-status-file-1')).not.toBeInTheDocument();
        expect(screen.queryByTestId('cek-status-file-3')).not.toBeInTheDocument();
    });

    it('stops a file that is too large before sending it', async () => {
        const user = userEvent.setup({ applyAccept: false });
        render(<CekStatusData />);

        const big = new File(['x'.repeat(2 * 1024 * 1024)], 'kk.jpg', { type: 'image/jpeg' });
        await user.upload(screen.getByTestId('cek-status-file-2'), big);

        expect(await screen.findByText('Ukuran berkas lebih dari 1 MB.')).toBeInTheDocument();
        expect(router.reload).not.toHaveBeenCalled();
    });

    it('links the card when it is ready and explains when it is not', () => {
        const { unmount } = render(<CekStatusData />);
        expect(screen.getByTestId('cek-status-card')).toHaveAttribute('href', '/cek-status/kartu');
        unmount();

        page.props = dataProps({ card: { state: 'waits', url: null } }) as unknown as Record<string, unknown>;
        render(<CekStatusData />);
        expect(screen.queryByTestId('cek-status-card')).not.toBeInTheDocument();
        expect(screen.getByText('Kartu bisa diunduh setelah data diperiksa panitia.')).toBeInTheDocument();
    });

    it('leaves out the sections of switched-off modules and signs out', async () => {
        const user = userEvent.setup();
        page.props = dataProps({ documents: [], test: null, card: null }) as unknown as Record<string, unknown>;
        render(<CekStatusData />);

        expect(screen.queryByTestId('cek-status-test')).not.toBeInTheDocument();
        expect(screen.queryByTestId('cek-status-card')).not.toBeInTheDocument();
        expect(screen.queryByTestId('cek-status-doc-1')).not.toBeInTheDocument();

        await user.click(screen.getByTestId('cek-status-sign-out'));
        expect(router.post).toHaveBeenCalledWith('/cek-status/keluar');
    });
});
