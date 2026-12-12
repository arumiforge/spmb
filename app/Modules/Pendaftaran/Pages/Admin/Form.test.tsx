import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import { daftarText } from '../daftar/test-fixtures';
import Form from './Form';
import type { StaffFormProps } from './form/types';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    Daftar: daftarText,
    PendaftarForm: {
        staffOnly: 'Hanya diisi petugas.',
        class: 'Kelas',
        wave: 'Gelombang',
        number: 'Nomor pendaftaran',
        method: 'Siapa yang mengisi formulir?',
        methodOptions: { mandiri: 'Orang tua mengisi sendiri', dibantu: 'Dibantu petugas di sekolah' },
        confirmedBy: 'Disetujui orang tua atau wali',
        save: 'Simpan Pendaftaran',
        saveEdit: 'Simpan Perubahan',
        publicLink: 'Buka formulir online',
        sections: { statements: 'Pernyataan' },
        errors: {
            wave: 'Pilih gelombang dari daftar.',
            statements: 'Centang semua pernyataan wajib yang sudah disetujui orang tua atau wali.',
        },
    },
};

const filled = {
    full_name: 'Ahmad Fauzi',
    gender: 'L',
    birth_place: 'Kudus',
    birth_date: '2015-05-01',
    kk_number: '',
    address: 'Jl. Mawar 1',
    father_name: 'Budi',
    mother_name: '',
    contact_phone: '0812 3456 7890',
    contact_phone_owner: 'father',
    origin_school_name: 'SD 1 Kudus',
    origin_school_id: '',
    has_guardian: '0',
    province_code: '',
    regency_code: '',
    district_code: '',
    village_code: '',
    method: 'dibantu',
    notes: '',
};

const fields = {
    full_name: 'required',
    gender: 'required',
    birth_place: 'required',
    birth_date: 'required',
    kk_number: 'staff',
    address: 'required',
    father_name: 'optional',
    mother_name: 'optional',
    contact_phone: 'required',
    contact_phone_owner: 'required',
    origin_school_name: 'required',
} as const;

function show(overrides: Partial<StaffFormProps> = {}) {
    setPage({
        props: {
            ...sharedProps({ t }),
            title: 'Formulir Cadangan',
            description: '',
            mode: 'create',
            registration: null,
            fields: { ...fields },
            values: { ...filled, class_type_id: '', wave_id: '7' },
            classes: [
                { id: 1, code: 1, name: 'Kelas Reguler' },
                { id: 2, code: 2, name: 'Kelas Tahfidz' },
            ],
            statements: [
                {
                    id: 10,
                    classTypeId: null,
                    code: 'data_benar',
                    text: 'Data yang diisi benar.',
                    version: 1,
                    required: true,
                },
                { id: 11, classTypeId: 2, code: 'siap_mondok', text: 'Siap mondok.', version: 1, required: true },
            ],
            waves: [
                { id: 6, label: 'Gelombang 1 (Ditutup)', status: 'ditutup' },
                { id: 7, label: 'Gelombang 2 (Dibuka)', status: 'aktif' },
            ],
            links: {
                save: '/admin/pendaftar/tambah',
                back: '/admin/pendaftar',
                publicForm: '/daftar',
                schoolSearch: '/sekolah-asal/cari',
                regionChildren: null,
            },
            ...overrides,
        },
    });

    return render(<Form />);
}

const sent = () => router.visit.mock.calls.at(-1) as [string, { method: string; data: Record<string, unknown> }];

beforeEach(() => router.visit.mockReset());
afterEach(() => resetPage());

describe('Pendaftaran/Admin/Form (backup form)', () => {
    it('marks staff-only fields and links the public form', () => {
        show();

        expect(screen.getByText('Hanya diisi petugas.', { exact: false })).toBeInTheDocument();
        expect(screen.getByLabelText(/kk_number|Kartu Keluarga/)).toBeInTheDocument();
        expect(screen.getByRole('link', { name: /Buka formulir online/ })).toHaveAttribute('href', '/daftar');
        expect(screen.getByRole('radio', { name: 'Dibantu petugas di sekolah' })).toBeChecked();
    });

    it('needs a class and the required statements before sending', async () => {
        const user = userEvent.setup();
        show();

        await user.click(screen.getByRole('button', { name: /Simpan Pendaftaran/ }));
        expect(await screen.findByText('Pilih kelas terlebih dahulu.')).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();

        await user.click(screen.getByRole('radio', { name: 'Kelas Tahfidz' }));
        const statements = screen.getByRole('group', { name: 'Disetujui orang tua atau wali' });
        expect(within(statements).getByText('Siap mondok.')).toBeInTheDocument();

        await user.click(within(statements).getByRole('checkbox', { name: /Data yang diisi benar/ }));
        await user.click(screen.getByRole('button', { name: /Simpan Pendaftaran/ }));
        expect(
            await screen.findByText('Centang semua pernyataan wajib yang sudah disetujui orang tua atau wali.'),
        ).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();

        await user.click(within(statements).getByRole('checkbox', { name: /Siap mondok/ }));
        await user.click(screen.getByRole('button', { name: /Simpan Pendaftaran/ }));

        expect(router.visit).toHaveBeenCalledTimes(1);
        const [url, options] = sent();
        expect(url).toBe('/admin/pendaftar/tambah');
        expect(options.method).toBe('post');
        expect(options.data).toMatchObject({
            class_type_id: '2',
            wave_id: '7',
            method: 'dibantu',
            full_name: 'Ahmad Fauzi',
            statements: [10, 11],
        });
    });

    it('clears the ticks when another class is chosen', async () => {
        const user = userEvent.setup();
        show({ values: { ...filled, class_type_id: '2', wave_id: '7' } });

        await user.click(screen.getByRole('checkbox', { name: /Siap mondok/ }));
        expect(screen.getByRole('checkbox', { name: /Siap mondok/ })).toBeChecked();
        await user.click(screen.getByRole('radio', { name: 'Kelas Reguler' }));
        await user.click(screen.getByRole('radio', { name: 'Kelas Tahfidz' }));
        expect(screen.getByRole('checkbox', { name: /Siap mondok/ })).not.toBeChecked();
    });
});

describe('Pendaftaran/Admin/Form (correction)', () => {
    it('shows the number, no class, wave or statements, and sends the fields only', async () => {
        const user = userEvent.setup();
        show({
            mode: 'edit',
            registration: {
                id: 5,
                number: '2711001',
                name: 'Ahmad Fauzi',
                className: 'Kelas Reguler',
                waveName: 'Gelombang 1',
            },
            values: { ...filled, kk_number: '3319010101010001' },
            classes: [],
            statements: [],
            waves: [],
            links: {
                save: '/admin/pendaftar/5/ubah',
                back: '/admin/pendaftar/5',
                publicForm: null,
                schoolSearch: '/sekolah-asal/cari',
                regionChildren: null,
            },
        });

        expect(screen.getByText('2711001')).toBeInTheDocument();
        expect(screen.queryByRole('radio', { name: 'Kelas Reguler' })).not.toBeInTheDocument();
        expect(screen.queryByText('Pernyataan')).not.toBeInTheDocument();

        await user.clear(screen.getByLabelText(/Nama lengkap/));
        await user.type(screen.getByLabelText(/Nama lengkap/), 'Ahmad Fauzan');
        await user.click(screen.getByRole('button', { name: /Simpan Perubahan/ }));

        const [url, options] = sent();
        expect(url).toBe('/admin/pendaftar/5/ubah');
        expect(options.data).toMatchObject({ full_name: 'Ahmad Fauzan', kk_number: '3319010101010001' });
        expect(options.data).not.toHaveProperty('statements');
        expect(options.data).not.toHaveProperty('wave_id');
    });
});
