import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import Popup from './Popup';
import type { PopupProps } from './types';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    Situs: {
        popupStateLive: 'Popup sedang tampil di halaman depan.',
        popupStateOff: 'Popup sedang mati.',
        popupEnabled: 'Tampilkan popup di halaman depan',
        popupFieldTitle: 'Judul',
        popupFieldButtonLabel: 'Tulisan tombol',
        popupFieldButtonUrl: 'Tautan tombol',
        popupRemoveImage: 'Hapus gambar',
        popupImageCurrent: 'Gambar sekarang',
        popupAttachmentCurrent: 'Lampiran sekarang: {0}',
        popupTitleRequired: 'Isi judul popup sebelum menyalakannya.',
        popupButtonIncomplete: 'Isi tulisan tombol dan tautannya, atau kosongkan keduanya.',
        popupSave: 'Simpan popup',
        popupPreviewLink: 'Pratinjau',
    },
    App: { cancel: 'Batal' },
};

type Props = Pick<PopupProps, 'values' | 'state' | 'image' | 'attachment'>;

const values = {
    enabled: false,
    title: '',
    text: '',
    buttonLabel: '',
    buttonUrl: '',
    startsOn: '',
    endsOn: '',
    frequency: 'once',
};

function show(props: Partial<Props> = {}) {
    setPage({
        props: {
            ...sharedProps({ t }),
            values,
            state: 'off',
            image: null,
            attachment: null,
            frequencies: [
                { value: 'once', label: 'Sekali saja' },
                { value: 'daily', label: 'Sekali sehari' },
            ],
            locales: [],
            limits: { title: 120, text: 3000, buttonLabel: 40, buttonUrl: 255, imageKb: 2048, attachmentKb: 5120 },
            links: { action: '/admin/popup', preview: '/?popup=pratinjau' },
            ...props,
        },
    });
    render(<Popup />);
}

afterEach(() => {
    resetPage();
    vi.clearAllMocks();
});

describe('Popup admin page', () => {
    it('says whether the popup shows and links the preview', () => {
        show({ state: 'live', values: { ...values, enabled: true, title: 'Pendaftaran dibuka' } });
        expect(screen.getByText(/Popup sedang tampil di halaman depan\./)).toBeInTheDocument();
        expect(screen.getByRole('link', { name: /Pratinjau/ })).toHaveAttribute('href', '/?popup=pratinjau');
    });

    it('shows the current files with their remove boxes', () => {
        show({ image: '/popup/gambar?v=1', attachment: { name: 'Brosur.pdf', url: '/popup/lampiran' } });
        expect(screen.getByRole('img', { name: 'Gambar sekarang' })).toHaveAttribute('src', '/popup/gambar?v=1');
        expect(screen.getByRole('link', { name: 'Lampiran sekarang: Brosur.pdf' })).toHaveAttribute(
            'href',
            '/popup/lampiran',
        );
        expect(screen.getByRole('checkbox', { name: 'Hapus gambar' })).not.toBeChecked();
    });

    it('needs a title to switch on and both parts of a button', async () => {
        show();
        await userEvent.click(screen.getByRole('switch', { name: /Tampilkan popup/ }));
        await userEvent.type(screen.getByRole('textbox', { name: /Tulisan tombol/ }), 'Daftar');
        await userEvent.click(screen.getByRole('button', { name: /Simpan popup/ }));

        expect(await screen.findByText('Isi judul popup sebelum menyalakannya.')).toBeInTheDocument();
        expect(screen.getByText('Isi tulisan tombol dan tautannya, atau kosongkan keduanya.')).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();
    });

    it('sends the form as multipart data', async () => {
        show({ image: '/popup/gambar?v=1' });
        await userEvent.type(screen.getByRole('textbox', { name: /^Judul/ }), 'Pendaftaran dibuka');
        await userEvent.click(screen.getByRole('checkbox', { name: 'Hapus gambar' }));
        await userEvent.click(screen.getByRole('button', { name: /Simpan popup/ }));

        expect(router.visit).toHaveBeenCalledWith(
            '/admin/popup',
            expect.objectContaining({
                method: 'post',
                forceFormData: true,
                data: expect.objectContaining({ title: 'Pendaftaran dibuka', remove_image: true, enabled: false }),
            }),
        );
        const data = vi.mocked(router.visit).mock.calls[0]![1]!.data as Record<string, unknown>;
        expect(data).not.toHaveProperty('image');
    });
});
