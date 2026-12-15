import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import PengumumanDetail from './PengumumanDetail';
import { detailProps } from './pengumuman/test-fixtures';
import type { PengumumanDetailProps } from './pengumuman/types';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const show = (overrides: Partial<PengumumanDetailProps> = {}, announcement = {}) =>
    setPage({ url: '/admin/pengumuman/3', props: detailProps(overrides, announcement) as never });

beforeEach(() => router.post.mockReset());
afterEach(() => resetPage());

describe('Pengumuman/PengumumanDetail', () => {
    it('previews a draft and lets an approver approve it with a publish time', async () => {
        const user = userEvent.setup();
        show();
        render(<PengumumanDetail />);

        expect(screen.getByTestId('state-hint')).toHaveTextContent('Pengumuman ini masih draf.');
        expect(screen.getByRole('heading', { level: 2, name: 'Jadwal tes' })).toBeInTheDocument();
        expect(screen.getByText('08.00').tagName).toBe('STRONG');
        expect(screen.getByRole('tab', { name: 'Arab' })).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: 'Kembalikan ke draf' })).not.toBeInTheDocument();
        expect(screen.getByRole('button', { name: 'Hapus' })).toBeInTheDocument();

        await user.click(screen.getByRole('button', { name: 'Setujui dan jadwalkan' }));
        const dialog = screen.getByRole('dialog', { name: 'Setujui pengumuman "Jadwal tes"?' });
        const field = within(dialog).getByLabelText('Waktu terbit');
        expect(field).toHaveValue('2027-01-05T08:00');
        await user.clear(field);
        await user.type(field, '2027-01-06T09:30');
        await user.click(within(dialog).getByRole('button', { name: 'Setujui' }));

        expect(router.post).toHaveBeenCalledWith(
            '/admin/pengumuman/3/setujui',
            { publish_at: '2027-01-06T09:30' },
            expect.anything(),
        );
    });

    it('asks for a reason before returning a scheduled announcement to draft', async () => {
        const user = userEvent.setup();
        show(
            {
                links: {
                    ...detailProps().links,
                    delete: null,
                    approve: null,
                    return: '/admin/pengumuman/3/kembalikan',
                },
            },
            { state: 'scheduled', statusCode: 'approved', publishWhen: '5 Januari 2027, 08.00 WIB' },
        );
        render(<PengumumanDetail />);

        expect(screen.getByTestId('state-hint')).toHaveTextContent('Tampil otomatis pada 5 Januari 2027, 08.00 WIB.');
        expect(screen.queryByRole('button', { name: 'Hapus' })).not.toBeInTheDocument();

        await user.click(screen.getByRole('button', { name: 'Kembalikan ke draf' }));
        const dialog = screen.getByRole('dialog');
        await user.type(within(dialog).getByRole('textbox'), 'ok');
        await user.click(within(dialog).getByRole('button', { name: 'Kembalikan ke draf' }));
        expect(within(dialog).getByRole('alert')).toHaveTextContent('Tulis alasan, paling sedikit 5 huruf.');
        expect(router.post).not.toHaveBeenCalled();

        await user.type(within(dialog).getByRole('textbox'), 'eh, tanggal salah');
        await user.click(within(dialog).getByRole('button', { name: 'Kembalikan ke draf' }));
        expect(router.post).toHaveBeenCalledWith(
            '/admin/pengumuman/3/kembalikan',
            { alasan: 'okeh, tanggal salah' },
            expect.anything(),
        );
    });

    it('confirms before publishing now', async () => {
        const user = userEvent.setup();
        show();
        render(<PengumumanDetail />);

        await user.click(screen.getByRole('button', { name: 'Terbitkan sekarang' }));
        await user.click(screen.getByRole('button', { name: 'Terbitkan' }));
        expect(router.post).toHaveBeenCalledWith('/admin/pengumuman/3/terbitkan', {}, expect.anything());
    });

    it('gives a writer without approval rights only edit and delete', () => {
        show({
            canApprove: false,
            links: { ...detailProps().links, approve: null, publish: null },
        });
        render(<PengumumanDetail />);

        expect(screen.getByTestId('state-hint')).toHaveTextContent('Minta Admin Sekolah menyetujuinya.');
        expect(screen.queryByRole('button', { name: 'Setujui dan jadwalkan' })).not.toBeInTheDocument();
        expect(screen.queryByRole('button', { name: 'Terbitkan sekarang' })).not.toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'Ubah' })).toHaveAttribute('href', '/admin/pengumuman/3/ubah');
    });

    it('links a live result announcement to the website and to Hasil Seleksi', () => {
        show(
            {
                links: {
                    ...detailProps().links,
                    delete: null,
                    approve: null,
                    publish: null,
                    return: '/admin/pengumuman/3/kembalikan',
                    public: '/pengumuman/jadwal-tes',
                    hasilSeleksi: '/admin/hasil-seleksi',
                },
            },
            { kind: 'result', state: 'live', statusCode: 'published' },
        );
        render(<PengumumanDetail />);

        expect(screen.getByRole('link', { name: 'Lihat di website' })).toHaveAttribute(
            'href',
            '/pengumuman/jadwal-tes',
        );
        expect(screen.getByRole('link', { name: 'Buka Hasil Seleksi' })).toHaveAttribute(
            'href',
            '/admin/hasil-seleksi',
        );
        expect(screen.getByTestId('state-hint')).toHaveTextContent('sedang tampil');
    });
});
