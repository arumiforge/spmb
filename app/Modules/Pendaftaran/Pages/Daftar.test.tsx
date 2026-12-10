import { render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';

import Daftar from './Daftar';
import { DRAFT_KEY } from './daftar/draft';
import { daftarProps } from './daftar/test-fixtures';
import type { DaftarProps } from './daftar/types';

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown>, flash: {} }));
const router = vi.hoisted(() => ({ post: vi.fn(), visit: vi.fn(), get: vi.fn(), on: vi.fn(() => () => {}) }));

vi.mock('@inertiajs/react', () => ({ usePage: () => page, router, Head: () => null }));

const filled = {
    class_type_id: '2',
    method: 'mandiri',
    has_guardian: '0',
    full_name: 'Ahmad Fauzi',
    gender: 'L',
    birth_place: 'Kudus',
    birth_date: '2015-05-01',
    nisn: '',
    address: 'Jl. Mawar 1',
    father_name: 'Budi',
    mother_name: '',
    guardian_name: '',
    contact_phone: '0812 3456 7890',
    contact_phone_owner: 'father',
    origin_school_name: 'SD 1 Kudus',
    origin_school_id: '',
};

function storeDraft(step: string, values: Record<string, string> = filled) {
    localStorage.setItem(
        DRAFT_KEY,
        JSON.stringify({ version: 1, savedAt: Date.now(), step, classId: values.class_type_id ?? '', values }),
    );
}

function show(overrides: Partial<DaftarProps> = {}) {
    page.props = daftarProps(overrides) as unknown as Record<string, unknown>;

    return render(<Daftar />);
}

describe('Daftar page', () => {
    beforeEach(() => {
        localStorage.clear();
        router.post.mockReset();
    });

    afterEach(() => localStorage.clear());

    it('shows a friendly closed card with the next wave and no form', () => {
        show({
            closed: {
                reason: 'no_wave',
                nextWave: { name: 'Gelombang 2', opensAt: '2027-05-01T08:00:00+07:00', opensAtLabel: '1 Mei 2027' },
            },
        });

        expect(screen.getByText('Pendaftaran online belum bisa dipakai')).toBeInTheDocument();
        expect(screen.getByText('Saat ini belum ada gelombang pendaftaran yang dibuka.')).toBeInTheDocument();
        expect(screen.getByText('Gelombang 2 dibuka 1 Mei 2027.')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: /Lihat jadwal pendaftaran/ })).toHaveAttribute('href', '/jadwal');
        expect(screen.getByRole('link', { name: /Kembali ke beranda/ })).toHaveAttribute('href', '/');
        expect(screen.queryByTestId('daftar-start')).not.toBeInTheDocument();
    });

    it('asks the class and the method before the first step', async () => {
        const user = userEvent.setup();
        const { container } = show();

        await user.click(screen.getByTestId('daftar-start'));
        expect(await screen.findByText('Pilih kelas terlebih dahulu.')).toBeInTheDocument();
        expect(screen.getByText('Pilih siapa yang mengisi formulir ini.')).toBeInTheDocument();

        await user.click(screen.getByTestId('daftar-class-2'));
        expect(screen.getByTestId('daftar-class-2')).toHaveAttribute('aria-pressed', 'true');
        await user.click(container.querySelector('#method-dibantu') as HTMLElement);
        await user.click(screen.getByTestId('daftar-start'));

        expect(await screen.findByRole('heading', { level: 2, name: 'Data calon murid' })).toBeInTheDocument();
        expect(container.querySelector('input[name="full_name"]')).toBeInTheDocument();
        expect(container.querySelector('input[name="birth_date"]')).toHaveAttribute('type', 'date');
        expect(container.querySelector('#gender-L')).toBeInTheDocument();
        expect(screen.getByText('10 angka. Bisa ditanyakan ke sekolah asal.')).toBeInTheDocument();
        // Keys missing from `fields` are not shown.
        expect(container.querySelector('input[name="nik"]')).not.toBeInTheDocument();
        expect(screen.getByText('Kelas Tahfidz')).toBeInTheDocument();
        expect(screen.getAllByText('Langkah 1 dari 5').length).toBeGreaterThan(0);
    });

    it('checks a step before moving on and keeps values on Back', async () => {
        const user = userEvent.setup();
        storeDraft('identitas', { ...filled, full_name: '', birth_place: '' });
        const { container } = show();

        expect(await screen.findByText('Isian yang belum dikirim dipulihkan dari perangkat ini.')).toBeInTheDocument();
        await user.click(screen.getByTestId('daftar-next'));

        expect(await screen.findByText('Nama lengkap wajib diisi.')).toBeInTheDocument();
        expect(screen.getByText('Ada isian yang perlu diperbaiki di langkah ini.')).toBeInTheDocument();

        await user.type(container.querySelector('input[name="full_name"]') as HTMLElement, 'Ahmad');
        await waitFor(() => expect(screen.queryByText('Nama lengkap wajib diisi.')).not.toBeInTheDocument());
        await user.type(container.querySelector('input[name="birth_place"]') as HTMLElement, 'Kudus');
        await user.click(screen.getByTestId('daftar-next'));

        expect(await screen.findByRole('heading', { level: 2, name: 'Sekolah asal' })).toBeInTheDocument();
        await user.click(screen.getByTestId('daftar-back'));
        expect(container.querySelector('input[name="full_name"]')).toHaveValue('Ahmad');
    });

    it('keeps the send button off until every required statement is ticked, then posts the values', async () => {
        const user = userEvent.setup();
        storeDraft('konfirmasi');
        show();

        const submit = await screen.findByTestId('daftar-submit');
        expect(screen.getByText('Ahmad Fauzi')).toBeInTheDocument();
        expect(screen.getByText('Laki-laki')).toBeInTheDocument();
        // Class 2 shows its own statement plus the ones for every class.
        expect(screen.getByTestId('daftar-statement-data_benar')).not.toBeChecked();
        expect(screen.getByTestId('daftar-statement-siap_mondok')).toBeInTheDocument();
        expect(submit).toBeDisabled();

        await user.click(screen.getByTestId('daftar-statement-data_benar'));
        expect(submit).toBeDisabled();
        await user.click(screen.getByTestId('daftar-statement-siap_mondok'));
        expect(submit).toBeEnabled();
        await user.click(screen.getByTestId('daftar-statement-siap_mondok'));
        expect(submit).toBeDisabled();
        await user.click(screen.getByTestId('daftar-statement-siap_mondok'));

        await user.click(submit);

        expect(router.post).toHaveBeenCalledTimes(1);
        const [url, data] = router.post.mock.calls[0] as [string, Record<string, unknown>];
        expect(url).toBe('/daftar');
        expect(data).toMatchObject({
            class_type_id: '2',
            method: 'mandiri',
            has_guardian: '0',
            full_name: 'Ahmad Fauzi',
            origin_school_id: '',
            province_code: '',
            statements: [10, 11],
            website: '',
        });
    });

    it('clears the ticks when a value changes after ticking', async () => {
        const user = userEvent.setup();
        storeDraft('konfirmasi');
        const { container } = show();

        await user.click(await screen.findByTestId('daftar-statement-data_benar'));
        await user.click(screen.getByTestId('daftar-statement-siap_mondok'));
        expect(screen.getByTestId('daftar-submit')).toBeEnabled();

        await user.click(screen.getByRole('button', { name: 'Ubah bagian Data calon murid' }));
        await user.type(container.querySelector('input[name="birth_place"]') as HTMLElement, ' Kota');
        for (let step = 0; step < 4; step++) {
            await user.click(screen.getByTestId('daftar-next'));
        }

        expect(await screen.findByText('Centang dihapus karena ada data yang diubah.')).toBeInTheDocument();
        expect(screen.getByTestId('daftar-statement-data_benar')).not.toBeChecked();
        expect(screen.getByTestId('daftar-submit')).toBeDisabled();
    });

    it('puts server errors on the fields and opens the first step that holds one', async () => {
        const user = userEvent.setup();
        router.post.mockImplementation((_url: string, _data: unknown, options: { onError?: (e: object) => void }) => {
            options.onError?.({ statements: 'Centang semua.', contact_phone: 'Nomor ini sudah dipakai.' });
        });
        storeDraft('konfirmasi', { ...filled, class_type_id: '1' });
        const { container } = show();

        await user.click(await screen.findByTestId('daftar-statement-data_benar'));
        await user.click(screen.getByTestId('daftar-submit'));

        expect(await screen.findByText('Nomor ini sudah dipakai.')).toBeInTheDocument();
        expect(screen.getByRole('heading', { level: 2, name: 'Orang tua atau wali' })).toBeInTheDocument();
        expect(container.querySelector('input[name="contact_phone"]')).toHaveAttribute('aria-invalid', 'true');
    });

    it('asks every required document before the last step', async () => {
        const user = userEvent.setup();
        storeDraft('berkas');
        show({
            documents: [
                {
                    id: 4,
                    code: 'surat_sd',
                    name: 'Surat keterangan dari SD/MI',
                    description: null,
                    required: true,
                    accept: ['application/pdf', 'image/jpeg', 'image/png'],
                    formats: 'PDF, JPG, atau PNG',
                    maxBytes: 5 * 1024 * 1024,
                    template: { url: '/contoh.pdf', label: 'Unduh contoh surat' },
                },
                {
                    id: 5,
                    code: 'foto',
                    name: 'Foto terbaru',
                    description: null,
                    required: true,
                    accept: ['image/jpeg', 'image/png'],
                    formats: 'JPG atau PNG',
                    maxBytes: 2 * 1024 * 1024,
                    template: null,
                },
            ],
            uploads: [{ documentTypeId: 5, name: 'foto.jpg', size: 120_000 }],
        });

        const block = await screen.findByTestId('daftar-doc-surat_sd');
        expect(block.querySelector('input[type="file"]')).toBeInTheDocument();
        expect(within(block).getByRole('link', { name: /Unduh contoh surat/ })).toHaveAttribute('href', '/contoh.pdf');
        expect(screen.getByTestId('daftar-doc-foto-done')).toHaveTextContent('foto.jpg');

        await user.click(screen.getByTestId('daftar-next'));
        expect(await screen.findByText('Surat keterangan dari SD/MI belum diunggah.')).toBeInTheDocument();
        expect(screen.queryByTestId('daftar-submit')).not.toBeInTheDocument();
    });

    it('uploads a chosen file at once with the CSRF header', async () => {
        const user = userEvent.setup();
        document.cookie = 'XSRF-TOKEN=abc%3D';
        const fetchMock = vi.fn(
            async () =>
                new Response(JSON.stringify({ upload: { documentTypeId: 5, name: 'foto.png', size: 2048 } }), {
                    status: 200,
                }),
        );
        vi.stubGlobal('fetch', fetchMock);
        storeDraft('berkas');
        show({
            documents: [
                {
                    id: 5,
                    code: 'foto',
                    name: 'Foto terbaru',
                    description: null,
                    required: true,
                    accept: ['image/jpeg', 'image/png'],
                    formats: 'JPG atau PNG',
                    maxBytes: 2 * 1024 * 1024,
                    template: null,
                },
            ],
        });

        const block = await screen.findByTestId('daftar-doc-foto');
        const input = block.querySelector('input[type="file"]') as HTMLInputElement;
        await user.upload(input, new File(['x'], 'foto.png', { type: 'image/png' }));

        expect(await screen.findByTestId('daftar-doc-foto-done')).toHaveTextContent('foto.png');
        const [url, init] = fetchMock.mock.calls[0] as unknown as [string, RequestInit];
        expect(url).toBe('/daftar/berkas');
        expect(init.headers).toMatchObject({ 'X-XSRF-TOKEN': 'abc=', 'X-Requested-With': 'XMLHttpRequest' });
        const body = init.body as FormData;
        expect(body.get('document_type_id')).toBe('5');
        expect((body.get('berkas') as File).name).toBe('foto.png');
        vi.unstubAllGlobals();
    });

    it('ignores a draft for a class that no longer exists', async () => {
        storeDraft('ortu', { ...filled, class_type_id: '9' });
        show();

        await waitFor(() => expect(screen.getByTestId('daftar-start')).toBeInTheDocument());
        expect(screen.queryByText('Isian yang belum dikirim dipulihkan dari perangkat ini.')).not.toBeInTheDocument();
    });
});
