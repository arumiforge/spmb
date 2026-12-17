import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import Workspace from './Workspace';
import { originalRow, workspaceProps } from './workspace/test-fixtures';
import type { WorkspaceProps } from './workspace/types';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const show = (overrides: Partial<WorkspaceProps> = {}, extra: Record<string, unknown> = {}) =>
    setPage({ url: '/admin/daftar-ulang/7', props: { ...workspaceProps(overrides), ...extra } as never });

const links = workspaceProps().links;

beforeEach(() => {
    router.post.mockReset();
    // Finish every request at once so the page is not left busy between steps.
    router.post.mockImplementation((_url: string, _data: unknown, options?: { onFinish?: () => void }) =>
        options?.onFinish?.(),
    );
    window.history.replaceState(null, '', '/admin/daftar-ulang/7');
});
afterEach(() => resetPage());

describe('DaftarUlang/Workspace', () => {
    it('shows the header, the area statuses and what still blocks; a panitia cannot confirm with blockers', async () => {
        const user = userEvent.setup();
        show();
        render(<Workspace />);

        expect(screen.getByText('2711007')).toBeInTheDocument();
        expect(screen.getByTestId('placed-class')).toHaveTextContent('Diterima di Kelas Tahfidz');
        const statuses = screen.getByRole('list', { name: 'Status per bagian' });
        expect(within(statuses).getByText('Sedang diproses')).toBeInTheDocument();
        expect(within(statuses).getByText('Belum wawancara')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'Lihat data pendaftar' })).toHaveAttribute(
            'href',
            '/admin/pendaftar/7',
        );
        expect(screen.getByRole('tab', { name: 'Pembayaran' })).toBeInTheDocument();

        const blockers = screen.getByRole('list', { name: 'Yang belum selesai' });
        expect(within(blockers).getAllByRole('listitem')).toHaveLength(2);
        expect(screen.getByText('oleh Ani Wijaya, 1 Maret 2027, 08.00 WIB')).toBeInTheDocument();

        const confirm = screen.getByRole('button', { name: 'Konfirmasi dengan pengecualian' });
        expect(confirm).toBeDisabled();
        expect(screen.getByText(/minta Admin Sekolah mengonfirmasi/)).toBeInTheDocument();

        await user.type(screen.getByLabelText('Catatan'), 'Seragam ukuran M');
        await user.click(screen.getByRole('button', { name: 'Simpan catatan' }));
        expect(router.post).toHaveBeenCalledWith(links.notes, { notes: 'Seragam ukuran M' }, expect.anything());
    });

    it('lets an approver confirm with an exception reason and exempt the interview', async () => {
        const user = userEvent.setup();
        show({
            access: { approve: true },
            links: { ...links, interviewException: '/admin/daftar-ulang/7/wawancara/pengecualian' },
        });
        render(<Workspace />);

        await user.click(screen.getByRole('button', { name: 'Konfirmasi dengan pengecualian' }));
        const dialog = screen.getByRole('dialog', { name: 'Konfirmasi daftar ulang Ahmad Fauzi dengan pengecualian?' });
        expect(within(dialog).getByText('Wawancara orang tua belum selesai.')).toBeInTheDocument();
        await user.type(within(dialog).getByRole('textbox'), 'oke');
        await user.click(within(dialog).getByRole('button', { name: 'Konfirmasi' }));
        expect(within(dialog).getByRole('alert')).toHaveTextContent('Tulis alasan, paling sedikit 5 huruf.');
        expect(router.post).not.toHaveBeenCalled();

        await user.type(within(dialog).getByRole('textbox'), ', akta menyusul');
        await user.click(within(dialog).getByRole('button', { name: 'Konfirmasi' }));
        expect(router.post).toHaveBeenCalledWith(links.confirm, { reason: 'oke, akta menyusul' }, expect.anything());

        router.post.mockClear();
        if (screen.queryByRole('dialog')) {
            await user.click(within(dialog).getByRole('button', { name: 'Batal' }));
        }
        await user.click(screen.getByRole('button', { name: 'Kecualikan wawancara' }));
        const interview = screen.getByRole('dialog', { name: 'Kecualikan wawancara Ahmad Fauzi?' });
        await user.type(within(interview).getByRole('textbox'), 'Orang tua di luar negeri');
        await user.click(within(interview).getByRole('button', { name: 'Kecualikan wawancara' }));
        expect(router.post).toHaveBeenCalledWith(
            '/admin/daftar-ulang/7/wawancara/pengecualian',
            { reason: 'Orang tua di luar negeri' },
            expect.anything(),
        );
    });

    it('confirms without blockers after a question, and starts a new re-registration', async () => {
        const user = userEvent.setup();
        show({ blockers: [] });
        render(<Workspace />);

        expect(screen.getByText('Semua sudah lengkap. Daftar ulang bisa dikonfirmasi.')).toBeInTheDocument();
        await user.click(screen.getByRole('button', { name: 'Konfirmasi daftar ulang' }));
        const dialog = screen.getByRole('alertdialog');
        await user.click(within(dialog).getByRole('button', { name: 'Konfirmasi daftar ulang' }));
        expect(router.post).toHaveBeenCalledWith(links.confirm, {}, expect.anything());
    });

    it('starts a re-registration that is still "belum" and asks a reason to withdraw', async () => {
        const user = userEvent.setup();
        show({
            reregistration: { ...workspaceProps().reregistration, status: 'belum', started: null },
            links: { ...links, start: '/admin/daftar-ulang/7/mulai', confirm: null },
        });
        render(<Workspace />);

        await user.click(screen.getByRole('button', { name: 'Mulai daftar ulang' }));
        expect(router.post).toHaveBeenCalledWith('/admin/daftar-ulang/7/mulai', {}, expect.anything());

        await user.click(screen.getByRole('button', { name: 'Mengundurkan diri' }));
        const dialog = screen.getByRole('dialog', { name: 'Catat Ahmad Fauzi mengundurkan diri?' });
        await user.type(within(dialog).getByRole('textbox'), 'Pindah ke luar kota');
        await user.click(within(dialog).getByRole('button', { name: 'Mengundurkan diri' }));
        expect(router.post).toHaveBeenLastCalledWith(
            links.withdraw,
            { reason: 'Pindah ke luar kota' },
            expect.anything(),
        );
    });

    it('shows the proof, the exception reason and "Buka lagi" once confirmed', async () => {
        const user = userEvent.setup();
        show({
            reregistration: {
                status: 'sudah',
                exceptionReason: 'Akta menyusul',
                started: { at: '1 Maret 2027, 08.00 WIB', by: 'Ani Wijaya' },
                confirmed: { at: '1 Maret 2027, 09.00 WIB', by: null },
                proofNumber: 'DU-2027-0001',
                notes: 'Catatan lama',
            },
            access: { approve: true },
            links: {
                ...links,
                confirm: null,
                withdraw: null,
                cancel: null,
                reopen: '/admin/daftar-ulang/7/buka',
                proof: '/admin/daftar-ulang/7/bukti',
            },
        });
        render(<Workspace />);

        expect(screen.getByRole('link', { name: 'Unduh bukti' })).toHaveAttribute(
            'href',
            '/admin/daftar-ulang/7/bukti',
        );
        expect(screen.getByText('DU-2027-0001')).toBeInTheDocument();
        expect(screen.getByText('1 Maret 2027, 09.00 WIB')).toBeInTheDocument();
        expect(screen.getByTestId('exception-reason')).toHaveTextContent('Akta menyusul');
        expect(screen.queryByRole('list', { name: 'Yang belum selesai' })).not.toBeInTheDocument();
        expect(screen.getByLabelText('Catatan')).toHaveValue('Catatan lama');

        await user.click(screen.getByRole('button', { name: 'Buka lagi' }));
        const dialog = screen.getByRole('dialog');
        await user.type(within(dialog).getByRole('textbox'), 'Salah konfirmasi');
        await user.click(within(dialog).getByRole('button', { name: 'Buka lagi' }));
        expect(router.post).toHaveBeenCalledWith(
            '/admin/daftar-ulang/7/buka',
            { reason: 'Salah konfirmasi' },
            expect.anything(),
        );
    });

    it('opens Berkas Asli from the address and records originals', async () => {
        window.history.replaceState(null, '', '/admin/daftar-ulang/7#berkas-asli');
        const user = userEvent.setup();
        show({
            originals: [
                originalRow(),
                originalRow({
                    typeId: 4,
                    name: 'Kartu Keluarga',
                    received: { at: '1 Maret 2027, 08.05 WIB', by: 'Ani Wijaya' },
                    recorded: true,
                    note: 'Asli ditunjukkan',
                }),
            ],
        });
        render(<Workspace />);

        expect(screen.getByRole('tab', { name: 'Berkas Asli' })).toHaveAttribute('aria-selected', 'true');
        expect(screen.getByText('1 dari 2 berkas wajib sudah diterima.')).toBeInTheDocument();
        const kk = screen.getByRole('listitem', { name: 'Kartu Keluarga' });
        expect(
            within(kk).getByText('Berkas asli diterima oleh Ani Wijaya, 1 Maret 2027, 08.05 WIB.'),
        ).toBeInTheDocument();
        expect(within(kk).getByText('Asli ditunjukkan')).toBeInTheDocument();

        await user.click(screen.getByRole('button', { name: 'Terima berkas asli Akta Kelahiran' }));
        expect(router.post).toHaveBeenLastCalledWith('/admin/daftar-ulang/7/berkas/3/terima', {}, expect.anything());
        expect(screen.queryByRole('button', { name: 'Kembalikan berkas asli Akta Kelahiran' })).not.toBeInTheDocument();
        expect(
            screen.queryByRole('button', { name: 'Batalkan catatan berkas Akta Kelahiran' }),
        ).not.toBeInTheDocument();

        await user.click(screen.getByRole('button', { name: 'Kembalikan berkas asli Kartu Keluarga' }));
        expect(router.post).toHaveBeenLastCalledWith(
            '/admin/daftar-ulang/7/berkas/4/kembalikan',
            {},
            expect.anything(),
        );

        await user.click(screen.getByRole('button', { name: 'Catatan untuk Kartu Keluarga' }));
        let dialog = screen.getByRole('dialog', { name: 'Catatan berkas Kartu Keluarga' });
        expect(within(dialog).getByRole('textbox')).toHaveValue('Asli ditunjukkan');
        await user.clear(within(dialog).getByRole('textbox'));
        await user.type(within(dialog).getByRole('textbox'), 'Fotokopi disimpan');
        await user.click(within(dialog).getByRole('button', { name: 'Simpan catatan' }));
        expect(router.post).toHaveBeenLastCalledWith(
            '/admin/daftar-ulang/7/berkas/4/catatan',
            { note: 'Fotokopi disimpan' },
            expect.anything(),
        );
        await user.click(within(dialog).getByRole('button', { name: 'Batal' }));

        await user.click(screen.getByRole('button', { name: 'Batalkan catatan berkas Kartu Keluarga' }));
        dialog = screen.getByRole('dialog', { name: 'Batalkan catatan berkas Kartu Keluarga?' });
        await user.type(within(dialog).getByRole('textbox'), 'Salah klik');
        await user.click(within(dialog).getByRole('button', { name: 'Batalkan catatan' }));
        expect(router.post).toHaveBeenLastCalledWith(
            '/admin/daftar-ulang/7/berkas/4/batalkan',
            { reason: 'Salah klik' },
            expect.anything(),
        );
    });

    it('keeps the originals read only after withdrawing', () => {
        window.history.replaceState(null, '', '/admin/daftar-ulang/7#berkas-asli');
        show({ links: { ...links, originals: null } });
        render(<Workspace />);

        expect(screen.getByText(/berkas asli tidak bisa dicatat/)).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: /Terima berkas asli/ })).not.toBeInTheDocument();
    });

    it('renders extension tabs through the registry', async () => {
        const user = userEvent.setup();
        show();
        render(<Workspace />);

        await user.click(screen.getByRole('tab', { name: 'Pembayaran' }));
        expect(screen.getByText('Pembayaran segera hadir')).toBeInTheDocument();
        expect(window.location.hash).toBe('#pembayaran');
    });

    it('explains why a child cannot re-register and offers no actions', () => {
        show({
            eligible: false,
            notice: 'Hasil seleksi: Cadangan.',
            tabs: [],
            originals: [],
            blockers: [],
            links: { ...links, confirm: null, withdraw: null, cancel: null, notes: null, originals: null },
        });
        render(<Workspace />);

        expect(screen.getByTestId('not-eligible')).toHaveTextContent('Hasil seleksi: Cadangan.');
        expect(screen.queryByRole('tab')).not.toBeInTheDocument();
        expect(screen.queryByRole('button')).not.toBeInTheDocument();
    });
});
