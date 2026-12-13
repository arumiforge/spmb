import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import BeritaSingkat from './BeritaSingkat';
import type { NewsRow } from './types';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    Situs: {
        newsAdd: 'Tambah berita',
        newsAddTitle: 'Tambah berita singkat',
        newsEditTitle: 'Ubah berita singkat',
        newsEmptyTitle: 'Belum ada berita singkat',
        newsOffNotice: 'Berita singkat sedang mati.',
        newsFieldText: 'Isi berita',
        newsFieldUrl: 'Tautan',
        newsSave: 'Simpan berita',
        newsSettingsSave: 'Simpan tampilan',
        newsInterval: 'Lama tampil (detik)',
        newsIntervalError: 'Isi angka {0} sampai {1}.',
        newsBadgeScheduled: 'Terjadwal',
        badgeShown: 'Tampil',
        linkInvalid: 'Tautan belum sesuai.',
        fieldStartsOn: 'Tampil mulai',
        fieldEndsOn: 'Tampil sampai',
        dateOrder: 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        hide: 'Sembunyikan',
        actionsFor: 'Pilihan untuk {0}',
        edit: 'Ubah',
        delete: 'Hapus',
    },
    App: { cancel: 'Batal' },
};

const item = (id: number, text: string, overrides: Partial<NewsRow> = {}): NewsRow => ({
    id,
    text,
    url: '',
    active: true,
    state: 'shown',
    dates: null,
    values: { text, url: '', starts_on: '', ends_on: '', is_active: true },
    links: {
        update: `/admin/berita-singkat/${id}/ubah`,
        toggle: `/admin/berita-singkat/${id}/aktifkan`,
        delete: `/admin/berita-singkat/${id}/hapus`,
    },
    ...overrides,
});

function show(items: NewsRow[], editing: number | 'new' | null = null, enabled = true) {
    setPage({
        props: {
            ...sharedProps({ t }),
            settings: { enabled, interval: '6' },
            items,
            showing: 1,
            editing,
            locales: ['en'],
            limits: { intervalMin: 3, intervalMax: 30, text: 160, url: 255 },
            links: {
                index: '/admin/berita-singkat',
                settings: '/admin/berita-singkat/pengaturan',
                create: '/admin/berita-singkat/tambah',
                order: '/admin/berita-singkat/urutkan',
                site: '/',
            },
        },
    });
    render(<BeritaSingkat />);
}

afterEach(() => {
    resetPage();
    vi.clearAllMocks();
});

describe('BeritaSingkat admin page', () => {
    it('shows the empty state', () => {
        show([]);
        expect(screen.getByText('Belum ada berita singkat')).toBeInTheDocument();
    });

    it('lists items with their state and says when the ticker is off', () => {
        show([item(1, 'Pendaftaran dibuka'), item(2, 'Tes Februari', { state: 'scheduled' })], null, false);
        expect(screen.getByText('Pendaftaran dibuka')).toBeInTheDocument();
        expect(screen.getByText('Terjadwal')).toBeInTheDocument();
        expect(screen.getByText('Berita singkat sedang mati.')).toBeInTheDocument();
    });

    it('saves the new order and hides an item', async () => {
        show([item(1, 'Pertama'), item(2, 'Kedua')]);

        await userEvent.click(screen.getByRole('button', { name: 'Pindah ke atas: Kedua' }));
        expect(router.post).toHaveBeenCalledWith(
            '/admin/berita-singkat/urutkan',
            { ids: ['2', '1'] },
            { preserveScroll: true, preserveState: true },
        );

        await userEvent.click(screen.getByRole('button', { name: 'Pilihan untuk Pertama' }));
        await userEvent.click(screen.getByRole('menuitem', { name: 'Sembunyikan' }));
        expect(router.post).toHaveBeenCalledWith(
            '/admin/berita-singkat/1/aktifkan',
            { aktif: '0' },
            { preserveScroll: true },
        );
    });

    it('checks the interval before saving the settings', async () => {
        show([item(1, 'Pertama')]);
        const interval = screen.getByRole('textbox', { name: /Lama tampil/ });

        await userEvent.clear(interval);
        await userEvent.type(interval, '99');
        await userEvent.click(screen.getByRole('button', { name: /Simpan tampilan/ }));
        expect(await screen.findByText('Isi angka 3 sampai 30.')).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();
    });

    it('refuses an unsafe link and sends a new item with its translation', async () => {
        show([], 'new');
        const dialog = screen.getByRole('dialog', { name: 'Tambah berita singkat' });

        await userEvent.type(within(dialog).getByRole('textbox', { name: /^Isi berita/ }), 'Tes tanggal 7');
        await userEvent.type(within(dialog).getByRole('textbox', { name: /^Tautan/ }), 'javascript:alert(1)');
        await userEvent.click(within(dialog).getByRole('button', { name: /Simpan berita/ }));
        expect(await within(dialog).findByText('Tautan belum sesuai.')).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();

        await userEvent.clear(within(dialog).getByRole('textbox', { name: /^Tautan/ }));
        await userEvent.type(within(dialog).getByRole('textbox', { name: /^Tautan/ }), '/jadwal');
        await userEvent.click(within(dialog).getByText('App.translationTitle'));
        await userEvent.type(within(dialog).getByRole('textbox', { name: 'App.translationEnglish' }), 'Test on 7');
        await userEvent.click(within(dialog).getByRole('button', { name: /Simpan berita/ }));

        expect(router.visit).toHaveBeenCalledWith(
            '/admin/berita-singkat/tambah',
            expect.objectContaining({
                method: 'post',
                data: expect.objectContaining({
                    text: 'Tes tanggal 7',
                    url: '/jadwal',
                    text_en: 'Test on 7',
                    is_active: true,
                }),
            }),
        );
    });
});
