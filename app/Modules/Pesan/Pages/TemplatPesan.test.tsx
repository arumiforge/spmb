import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import { texts } from './pengaturan/test-texts';
import type { TemplateRow } from './pengaturan/types';
import TemplatPesan from './TemplatPesan';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const row = (id: number, name: string, overrides: Partial<TemplateRow> = {}): TemplateRow => ({
    id,
    code: name.toLowerCase().replace(/\s+/g, '_'),
    name,
    event: null,
    eventLabel: null,
    active: false,
    preview: 'Halo Bapak/Ibu, {nama}',
    links: {
        edit: `/admin/pengaturan/templat-pesan/${id}/ubah`,
        toggle: `/admin/pengaturan/templat-pesan/${id}/aktifkan`,
        delete: `/admin/pengaturan/templat-pesan/${id}/hapus`,
    },
    ...overrides,
});

function show(templates: TemplateRow[]) {
    setPage({
        props: {
            ...sharedProps({ t: texts }),
            templates,
            links: { create: '/admin/pengaturan/templat-pesan/tambah' },
        },
    });
    render(<TemplatPesan />);
}

afterEach(() => {
    resetPage();
    vi.clearAllMocks();
});

describe('Pesan/TemplatPesan', () => {
    it('lists templates with when they are used and their state', () => {
        show([
            row(1, 'Pendaftaran diterima', {
                event: 'registration_received',
                eventLabel: 'Pendaftaran diterima',
                active: true,
            }),
            row(2, 'Pesan umum'),
        ]);

        const items = screen.getAllByRole('listitem');
        expect(within(items[0]!).getByText('Dikirim otomatis: Pendaftaran diterima')).toBeInTheDocument();
        expect(within(items[0]!).getAllByText('Menyala').length).toBeGreaterThan(0);
        expect(within(items[1]!).getByText('Dipilih saat mengirim')).toBeInTheDocument();
        expect(within(items[1]!).getByText('Halo Bapak/Ibu, {nama}')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: /Tambah templat/ })).toHaveAttribute(
            'href',
            '/admin/pengaturan/templat-pesan/tambah',
        );
    });

    it('switches a template on with one click', async () => {
        show([row(2, 'Pesan umum')]);
        await userEvent.click(screen.getByRole('switch', { name: 'Nyalakan Pesan umum' }));
        expect(router.post).toHaveBeenCalledWith(
            '/admin/pengaturan/templat-pesan/2/aktifkan',
            { aktif: '1' },
            { preserveScroll: true },
        );
    });

    it('asks before deleting and warns about automatic messages', async () => {
        show([row(1, 'Hasil', { event: 'result_published', eventLabel: 'Hasil seleksi terbit', active: true })]);
        await userEvent.click(screen.getByRole('button', { name: 'Pilihan untuk Hasil' }));
        await userEvent.click(screen.getByRole('menuitem', { name: 'Hapus' }));

        const dialog = await screen.findByRole('alertdialog');
        expect(within(dialog).getByText('Hapus templat "Hasil"?')).toBeInTheDocument();
        expect(within(dialog).getByText(/pesan "Hasil seleksi terbit" tidak dikirim lagi/)).toBeInTheDocument();
        await userEvent.click(within(dialog).getByRole('button', { name: 'Hapus' }));
        expect(router.post).toHaveBeenCalledWith(
            '/admin/pengaturan/templat-pesan/1/hapus',
            {},
            { preserveScroll: true },
        );
    });

    it('shows a friendly empty state', () => {
        show([]);
        expect(screen.getByText('Belum ada templat pesan. Tambahkan templat pertama.')).toBeInTheDocument();
    });
});
