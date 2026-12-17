import { fireEvent, render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import { texts } from './pengaturan/test-texts';
import type { TemplateValues } from './pengaturan/types';
import TemplatPesanForm from './TemplatPesanForm';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

function show(values: Partial<TemplateValues> = {}, activeByEvent = {}) {
    setPage({
        props: {
            ...sharedProps({ t: texts }),
            isNew: true,
            code: null,
            values: { name: '', body: '', event: '', is_active: true, ...values },
            events: [
                { value: 'registration_received', label: 'Pendaftaran diterima' },
                { value: 'result_published', label: 'Hasil seleksi terbit' },
            ],
            activeByEvent,
            placeholders: [
                { key: 'nama', label: 'Nama calon murid', example: 'Ahmad Fauzi' },
                { key: 'nomor', label: 'Nomor pendaftaran', example: '2711012' },
                { key: 'jadwal_tes', label: 'Jadwal tes (jika sudah ada)', example: '' },
            ],
            limits: { name: 100, body: 1000 },
            links: { action: '/admin/pengaturan/templat-pesan/tambah', back: '/admin/pengaturan/templat-pesan' },
        },
    });
    render(<TemplatPesanForm />);
}

afterEach(() => {
    resetPage();
    vi.clearAllMocks();
});

describe('Pesan/TemplatPesanForm', () => {
    it('inserts placeholders at the cursor and previews them with examples', async () => {
        show();
        const body = screen.getByRole('textbox', { name: /Isi pesan/ });
        await userEvent.type(body, 'Halo  ya');
        (body as HTMLTextAreaElement).setSelectionRange(5, 5);
        fireEvent.click(screen.getByRole('button', { name: 'Sisipkan Nama calon murid' }));

        expect(body).toHaveValue('Halo {nama} ya');
        expect(screen.getByTestId('template-preview')).toHaveTextContent('Halo Ahmad Fauzi ya');

        fireEvent.change(body, { target: { value: 'Tes {jadwal_tes}' } });
        expect(screen.getByTestId('template-preview')).toHaveTextContent('Tes -');
        expect(screen.getByTestId('body-count')).toHaveTextContent('16 dari 1000 huruf');
    });

    it('refuses unknown and private placeholders before sending', async () => {
        show({ name: 'Uji' });
        fireEvent.change(screen.getByRole('textbox', { name: /Isi pesan/ }), {
            target: { value: 'Penghasilan {penghasilan}' },
        });
        await userEvent.click(screen.getByRole('button', { name: /Simpan templat/ }));

        expect(await screen.findByText(/Kode \{penghasilan\} tidak dikenal/)).toHaveTextContent(
            'Data penghasilan, pekerjaan, NIK, dan NISN tidak boleh dikirim lewat WhatsApp.',
        );
        expect(router.visit).not.toHaveBeenCalled();
    });

    it('says which template goes off and sends an empty event for manual ones', async () => {
        show({ name: 'Baru', body: 'Halo {nama}' }, { registration_received: { id: 1, name: 'Pendaftaran diterima' } });
        expect(screen.queryByText(/akan dimatikan/)).not.toBeInTheDocument();

        await userEvent.click(screen.getByRole('radio', { name: /^Pendaftaran diterima/ }));
        expect(screen.getByText(/templat "Pendaftaran diterima" akan dimatikan/)).toBeInTheDocument();

        await userEvent.click(screen.getByRole('radio', { name: /^Dipilih saat mengirim/ }));
        await userEvent.click(screen.getByRole('button', { name: /Simpan templat/ }));
        expect(router.visit).toHaveBeenCalledWith(
            '/admin/pengaturan/templat-pesan/tambah',
            expect.objectContaining({
                data: { name: 'Baru', body: 'Halo {nama}', event: '', is_active: true },
            }),
        );
    });
});
