import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import TautanFooter from './TautanFooter';
import type { FooterLinkRow } from './types';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    Situs: {
        linksAdminTitle: 'Tautan bawah website',
        linksAdd: 'Tambah tautan',
        linksDefaultNote: 'Ini daftar bawaan.',
        linksFull: 'Paling banyak {0} tautan.',
        linksResetButton: 'Kembalikan ke bawaan',
        linksResetConfirm: 'Kembalikan daftar tautan ke bawaan?',
        linksEmptyTitle: 'Belum ada tautan',
        linkAddTitle: 'Tambah tautan baru',
        linkEditTitle: 'Ubah tautan',
        linkFieldLabel: 'Tulisan tautan',
        linkFieldUrl: 'Alamat tautan',
        linkUrlRequired: 'Isi alamat tautan.',
        linkSave: 'Simpan tautan',
        linkBadgeUnavailable: 'Belum tampil',
        badgeShown: 'Tampil',
        show: 'Tampilkan',
        hide: 'Sembunyikan',
        actionsFor: 'Pilihan untuk {0}',
        edit: 'Ubah',
        delete: 'Hapus',
    },
    App: { cancel: 'Batal' },
};

const link = (id: number, label: string, url: string, overrides: Partial<FooterLinkRow> = {}): FooterLinkRow => ({
    id,
    label,
    url,
    active: true,
    available: true,
    values: { label, url, active: true },
    links: {
        update: `/admin/tautan-footer/${id}/ubah`,
        publish: `/admin/tautan-footer/${id}/tampilkan`,
        delete: `/admin/tautan-footer/${id}/hapus`,
    },
    ...overrides,
});

const defaults = [
    link(1, 'Cek Status', '/cek-status'),
    link(2, 'Tanya Jawab', '/tanya-jawab', { available: false }),
    link(3, 'Panduan', '/panduan', { active: false }),
];

function show(
    items: FooterLinkRow[],
    options: { custom?: boolean; full?: boolean; editing?: number | 'new' | null } = {},
) {
    setPage({
        props: {
            ...sharedProps({ t }),
            items,
            custom: options.custom ?? false,
            full: options.full ?? false,
            max: 8,
            editing: options.editing ?? null,
            locales: [],
            limits: { label: 40, url: 255 },
            links: {
                index: '/admin/tautan-footer',
                create: '/admin/tautan-footer/tambah',
                order: '/admin/tautan-footer/urutkan',
                reset: '/admin/tautan-footer/kembalikan',
            },
        },
    });
    render(<TautanFooter />);
}

afterEach(() => {
    resetPage();
    vi.clearAllMocks();
});

describe('TautanFooter admin page', () => {
    it('shows the default list with its badges and no reset button', () => {
        show(defaults);
        expect(screen.getByText('Ini daftar bawaan.')).toBeInTheDocument();
        expect(screen.getByText('Belum tampil')).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: /Kembalikan ke bawaan/ })).not.toBeInTheDocument();
    });

    it('resets a custom list after a confirmation', async () => {
        show(defaults, { custom: true });
        await userEvent.click(screen.getByRole('button', { name: /Kembalikan ke bawaan/ }));
        const confirm = await screen.findByRole('alertdialog');
        await userEvent.click(within(confirm).getByRole('button', { name: 'Kembalikan ke bawaan' }));
        expect(router.post).toHaveBeenCalledWith('/admin/tautan-footer/kembalikan', {}, { preserveScroll: true });
    });

    it('saves the order by position and shows a hidden link', async () => {
        show(defaults);
        await userEvent.click(screen.getByRole('button', { name: 'Pindah ke bawah: Cek Status' }));
        expect(router.post).toHaveBeenCalledWith(
            '/admin/tautan-footer/urutkan',
            { ids: ['2', '1', '3'] },
            { preserveScroll: true, preserveState: true },
        );

        await userEvent.click(screen.getByRole('button', { name: 'Pilihan untuk Panduan' }));
        await userEvent.click(screen.getByRole('menuitem', { name: 'Tampilkan' }));
        expect(router.post).toHaveBeenCalledWith(
            '/admin/tautan-footer/3/tampilkan',
            { tampil: '1' },
            { preserveScroll: true },
        );
    });

    it('cannot add when the list is full', () => {
        show(defaults, { full: true, editing: 'new' });
        expect(screen.getByText('Paling banyak 8 tautan.')).toBeInTheDocument();
        expect(screen.getByRole('button', { name: /Tambah tautan/ })).toBeDisabled();
        expect(screen.queryByRole('dialog')).not.toBeInTheDocument();
    });

    it('needs an address and sends a new link', async () => {
        show(defaults, { editing: 'new' });
        const dialog = screen.getByRole('dialog', { name: 'Tambah tautan baru' });

        await userEvent.type(within(dialog).getByRole('textbox', { name: /Tulisan tautan/ }), 'Brosur');
        await userEvent.click(within(dialog).getByRole('button', { name: /Simpan tautan/ }));
        expect(await within(dialog).findByText('Isi alamat tautan.')).toBeInTheDocument();

        await userEvent.type(
            within(dialog).getByRole('textbox', { name: /Alamat tautan/ }),
            'https://example.org/brosur',
        );
        await userEvent.click(within(dialog).getByRole('button', { name: /Simpan tautan/ }));
        expect(router.visit).toHaveBeenCalledWith(
            '/admin/tautan-footer/tambah',
            expect.objectContaining({
                method: 'post',
                data: { label: 'Brosur', url: 'https://example.org/brosur', active: true },
            }),
        );
    });
});
