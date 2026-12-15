import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import PengumumanForm from './PengumumanForm';
import { formProps } from './pengumuman/test-fixtures';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const show = (overrides = {}) => setPage({ url: '/admin/pengumuman/tambah', props: formProps(overrides) as never });

beforeEach(() => router.visit.mockReset());
afterEach(() => resetPage());

describe('Pengumuman/PengumumanForm', () => {
    it('sends a new draft with an empty wave for "Semua gelombang"', async () => {
        const user = userEvent.setup();
        show();
        render(<PengumumanForm />);

        expect(screen.queryByTestId('back-to-draft')).not.toBeInTheDocument();
        await user.type(screen.getAllByRole('textbox', { name: /^Judul/ })[0]!, 'Jadwal tes');
        await user.type(screen.getAllByRole('textbox', { name: /^Isi pengumuman/ })[0]!, 'Tes mulai pukul 08.00.');
        await user.click(screen.getByRole('button', { name: 'Simpan draf' }));

        expect(router.visit).toHaveBeenCalledTimes(1);
        const [url, options] = router.visit.mock.calls[0] as [string, { data: Record<string, string> }];
        expect(url).toBe('/admin/pengumuman/tambah');
        expect(options.data).toMatchObject({ kind: 'general', wave_id: '', title: 'Jadwal tes', publish_at: '' });
    });

    it('asks for a title and a body', async () => {
        const user = userEvent.setup();
        show();
        render(<PengumumanForm />);

        await user.click(screen.getByRole('button', { name: 'Simpan draf' }));

        expect(await screen.findByText('Judul wajib diisi.')).toBeInTheDocument();
        expect(screen.getByText('Isi pengumuman wajib diisi.')).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();
    });

    it('warns that saving an approved announcement sends it back to draft', () => {
        show({
            editing: { id: 3, state: 'scheduled', slug: 'jadwal-tes' },
            values: { ...formProps().values, title: 'Jadwal tes', body: 'Isi', title_en: 'Test schedule' },
            links: {
                action: '/admin/pengumuman/3/ubah',
                cancel: '/admin/pengumuman/3',
                hasilSeleksi: '/admin/hasil-seleksi',
            },
        });
        render(<PengumumanForm />);

        expect(screen.getByTestId('back-to-draft')).toHaveTextContent('kembali menjadi draf');
        expect(screen.getByRole('button', { name: 'Simpan perubahan' })).toBeInTheDocument();
        // A filled-in translation opens the fold.
        expect(screen.getByTestId('translations')).toHaveAttribute('open');
        expect(screen.getByRole('textbox', { name: 'Judul (Inggris)' })).toHaveValue('Test schedule');
    });

    it('points a result announcement to Hasil Seleksi', async () => {
        const user = userEvent.setup();
        show();
        render(<PengumumanForm />);

        expect(screen.queryByRole('link', { name: 'Buka Hasil Seleksi' })).not.toBeInTheDocument();
        await user.click(screen.getByRole('radio', { name: /Hasil seleksi/ }));
        expect(screen.getByRole('link', { name: 'Buka Hasil Seleksi' })).toHaveAttribute(
            'href',
            '/admin/hasil-seleksi',
        );
    });
});
