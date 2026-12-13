import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ComponentProps } from 'react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import Pengaturan from './Pengaturan';
import type { ChoiceRow, Editing } from './types';

vi.mock('@inertiajs/react', async () => ({
    ...(await import('@/components/spmb/test-inertia')),
    Link: (props: ComponentProps<'a'>) => <a {...props} />,
}));

const t = {
    Asisten: {
        stateOn: 'Tanya Asisten tampil di website.',
        stateOff: 'Tanya Asisten belum tampil di website.',
        stateAiOff: 'Jawaban AI mati.',
        aiSettingsLink: 'Atur koneksi AI',
        fieldEnabled: 'Tampilkan Tanya Asisten di website',
        fieldGreeting: 'Sapaan pembuka',
        greetingTooLong: 'Sapaan pembuka paling panjang {0} huruf.',
        save: 'Simpan',
        pictureRemove: 'Hapus gambar asisten',
        pictureRemoveConfirm: 'Hapus gambar asisten?',
        choiceAdd: 'Tambah pilihan',
        choiceAddTitle: 'Tambah pilihan cepat',
        choiceEditTitle: 'Ubah pilihan cepat',
        choiceSave: 'Simpan pilihan',
        choiceHidden: 'Tidak tampil',
        choiceNoWhatsapp: 'Nomor WhatsApp sekolah belum diisi.',
        choicesDefaultNote: 'Ini daftar bawaan.',
        choicesResetButton: 'Kembalikan ke bawaan',
        fieldLabel: 'Tulisan tombol',
        fieldKind: 'Saat ditekan',
        kindLink: 'Buka halaman',
        kindAnswer: 'Tampilkan jawaban',
        kindWhatsapp: 'WhatsApp panitia',
        fieldUrl: 'Alamat halaman',
        fieldAnswer: 'Jawaban',
        urlInvalid: 'Alamat belum sesuai.',
        answerRequired: 'Jawaban wajib diisi.',
        noWhatsappNote: 'Nomor WhatsApp sekolah belum diisi.',
        actionsFor: 'Pilihan untuk {0}',
        edit: 'Ubah',
        delete: 'Hapus',
    },
    App: { cancel: 'Batal' },
};

const choice = (id: number, label: string, overrides: Partial<ChoiceRow> = {}): ChoiceRow => ({
    id,
    kind: 'link',
    label,
    url: '/persyaratan',
    preview: '',
    available: true,
    values: { kind: 'link', label, url: '/persyaratan', answer: '' },
    links: { update: `/admin/asisten/pilihan/${id}/ubah`, delete: `/admin/asisten/pilihan/${id}/hapus` },
    ...overrides,
});

const choices = [
    choice(1, 'Persyaratan'),
    choice(2, 'Hubungi panitia', {
        kind: 'whatsapp',
        url: '',
        available: false,
        values: { kind: 'whatsapp', label: 'Hubungi panitia', url: '', answer: '' },
    }),
];

function show(options: { editing?: Editing; picture?: string | null; ai?: string | null; custom?: boolean } = {}) {
    setPage({
        props: {
            ...sharedProps({ t }),
            values: { enabled: false, greeting: '' },
            enabled: false,
            greetingDefault: 'Halo!',
            picture: options.picture ?? null,
            choices,
            custom: options.custom ?? false,
            full: false,
            max: 8,
            editing: options.editing ?? null,
            aiOn: false,
            hasWhatsapp: false,
            how: ['Langkah satu'],
            locales: [],
            limits: { greeting: 300, label: 40, answer: 2000, url: 255, pictureKb: 2048 },
            links: {
                action: '/admin/asisten',
                removePicture: '/admin/asisten/gambar/hapus',
                create: '/admin/asisten/pilihan/tambah',
                order: '/admin/asisten/pilihan/urutkan',
                reset: '/admin/asisten/pilihan/kembalikan',
                ai: options.ai ?? null,
                log: '/admin/asisten/pertanyaan',
            },
        },
    });
    render(<Pengaturan />);
}

afterEach(() => {
    resetPage();
    vi.clearAllMocks();
});

describe('Asisten Pengaturan page', () => {
    it('shows the state, the default note and a choice that does not show', () => {
        show();
        expect(screen.getByText('Tanya Asisten belum tampil di website.')).toBeInTheDocument();
        expect(screen.queryByRole('link', { name: 'Atur koneksi AI' })).not.toBeInTheDocument();
        expect(screen.getByText('Ini daftar bawaan.')).toBeInTheDocument();
        expect(screen.getByText('Tidak tampil')).toBeInTheDocument();
        expect(screen.getByText('Langkah satu')).toBeInTheDocument();
    });

    it('links the AI page for Super Admin', () => {
        show({ ai: '/admin/asisten/ai' });
        expect(screen.getByRole('link', { name: 'Atur koneksi AI' })).toHaveAttribute('href', '/admin/asisten/ai');
    });

    it('saves the order of the quick choices by position', async () => {
        show();
        await userEvent.click(screen.getByRole('button', { name: 'Pindah ke atas: Hubungi panitia' }));
        expect(router.post).toHaveBeenCalledWith(
            '/admin/asisten/pilihan/urutkan',
            { ids: ['2', '1'] },
            { preserveScroll: true, preserveState: true },
        );
    });

    it('sends the general settings as multipart data', async () => {
        show();
        await userEvent.click(screen.getByRole('switch', { name: /Tampilkan Tanya Asisten/ }));
        await userEvent.type(screen.getByRole('textbox', { name: /^Sapaan pembuka/ }), 'Halo, selamat datang');
        await userEvent.click(screen.getByRole('button', { name: /^Simpan$/ }));

        expect(router.visit).toHaveBeenCalledWith(
            '/admin/asisten',
            expect.objectContaining({
                method: 'post',
                forceFormData: true,
                data: { enabled: true, greeting: 'Halo, selamat datang' },
            }),
        );
    });

    it('removes the picture after a confirmation', async () => {
        show({ picture: '/asisten/gambar?v=1' });
        await userEvent.click(screen.getByRole('button', { name: /Hapus gambar asisten/ }));
        const confirm = await screen.findByRole('alertdialog');
        await userEvent.click(within(confirm).getByRole('button', { name: 'Hapus gambar asisten' }));
        expect(router.post).toHaveBeenCalledWith('/admin/asisten/gambar/hapus', {}, { preserveScroll: true });
    });

    it('shows the fields of the chosen kind and sends a new answer choice', async () => {
        show({ editing: 'new' });
        const dialog = screen.getByRole('dialog', { name: 'Tambah pilihan cepat' });
        expect(within(dialog).getByRole('textbox', { name: /Alamat halaman/ })).toBeInTheDocument();

        await userEvent.type(within(dialog).getByRole('textbox', { name: /Tulisan tombol/ }), 'Seragam');
        await userEvent.click(within(dialog).getByRole('radio', { name: /Tampilkan jawaban/ }));
        expect(within(dialog).queryByRole('textbox', { name: /Alamat halaman/ })).not.toBeInTheDocument();
        await userEvent.click(within(dialog).getByRole('button', { name: /Simpan pilihan/ }));
        expect(await within(dialog).findByText('Jawaban wajib diisi.')).toBeInTheDocument();

        await userEvent.type(within(dialog).getByRole('textbox', { name: /^Jawaban/ }), 'Dibagikan saat daftar ulang.');
        await userEvent.click(within(dialog).getByRole('button', { name: /Simpan pilihan/ }));
        expect(router.visit).toHaveBeenCalledWith(
            '/admin/asisten/pilihan/tambah',
            expect.objectContaining({
                data: expect.objectContaining({
                    kind: 'answer',
                    label: 'Seragam',
                    answer: 'Dibagikan saat daftar ulang.',
                }),
            }),
        );
    });
});
