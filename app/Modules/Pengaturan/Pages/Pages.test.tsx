import { render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import Fitur from './Fitur';
import Keamanan from './Keamanan';
import Sekolah from './Sekolah';
import Server from './Server';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    Pengaturan: {
        name: 'Nama sekolah',
        save: 'Simpan Pengaturan',
        sectionIdentity: 'Identitas',
        sectionLanguages: 'Bahasa website',
        regionCode: 'Kabupaten/kota sekolah',
        regionCodeNone: 'Belum dipilih',
        featuresSave: 'Simpan Perubahan',
        featuresConfirmTitle: 'Simpan perubahan fitur?',
        featuresWaiting: 'Bisa dinyalakan setelah fitur {0} menyala.',
        featureAlwaysOn: 'Selalu menyala',
        enabledCount: '{0} dari {1} pengguna sudah aktif',
        serverOk: 'Semua pemeriksaan aman.',
        serverStatus: { ok: 'Aman', warn: 'Perhatian', bad: 'Masalah', info: 'Info' },
        serverSections: { upload: 'Unggah berkas', extensions: 'Ekstensi PHP' },
    },
    App: { save: 'Simpan', translationTitle: 'Terjemahan (tidak wajib)', translationEnglish: '{0} (English)' },
};

beforeEach(() => router.visit.mockReset());
afterEach(() => resetPage());

describe('Pengaturan/Sekolah', () => {
    const props = {
        t,
        values: {
            name: 'SMP Contoh',
            shortName: 'SMP C',
            primaryColor: '#0e7490',
            timezoneLabel: 'WIB',
            languageEn: true,
            languageAr: false,
        },
        images: [{ key: 'logo', accept: ['image/png'], maxSize: 2097152, url: '/aset/logo?v=1', slide: false }],
        regions: [{ label: 'Jawa Tengah', options: [{ value: '33.19', label: 'Kab. Kudus' }] }],
        translations: ['en'],
        mapUrl: '',
        action: '/admin/pengaturan/sekolah',
    };

    it('shows the sections, the rail, the region groups and the translation fold', () => {
        setPage({ props });
        render(<Sekolah />);

        expect(screen.getByRole('region', { name: 'Identitas' })).toBeInTheDocument();
        expect(screen.getByRole('navigation', { name: 'Isi halaman' })).toBeInTheDocument();
        expect(screen.getByRole('textbox', { name: /Nama sekolah/ })).toHaveValue('SMP Contoh');
        expect(screen.getByRole('option', { name: 'Kab. Kudus' }).closest('optgroup')).toHaveAttribute(
            'label',
            'Jawa Tengah',
        );
        expect(screen.getAllByText('Terjemahan (tidak wajib)').length).toBeGreaterThan(0);
        expect(screen.getByRole('img')).toHaveAttribute('src', '/aset/logo?v=1');
    });

    it('sends the settings as form data', async () => {
        const user = userEvent.setup();
        setPage({ props });
        render(<Sekolah />);

        await user.click(screen.getByRole('button', { name: 'Simpan Pengaturan' }));

        await waitFor(() => expect(router.visit).toHaveBeenCalledTimes(1));
        const [url, options] = router.visit.mock.calls[0] as unknown as [string, Record<string, unknown>];
        expect(url).toBe('/admin/pengaturan/sekolah');
        expect(options).toMatchObject({
            forceFormData: true,
            data: { name: 'SMP Contoh', languageEn: '1', languageAr: '0' },
        });
    });
});

describe('Pengaturan/Keamanan', () => {
    it('ticks the required roles and shows the counts', async () => {
        const user = userEvent.setup();
        setPage({
            props: {
                t,
                roles: [
                    { key: 'admin', title: 'Admin Sekolah', description: 'Mengatur', enabled: 1, total: 2 },
                    { key: 'petugas_tes', title: 'Petugas Tes', description: 'Nilai', enabled: 0, total: 0 },
                ],
                required: ['admin'],
                action: '/admin/pengaturan/keamanan',
            },
        });
        render(<Keamanan />);

        expect(screen.getByRole('checkbox', { name: /Admin Sekolah/ })).toBeChecked();
        expect(screen.getByText('1 dari 2 pengguna sudah aktif')).toBeInTheDocument();
        await user.click(screen.getByRole('checkbox', { name: /Petugas Tes/ }));
        await user.click(screen.getByRole('button', { name: 'Simpan' }));

        await waitFor(() => expect(router.visit).toHaveBeenCalledTimes(1));
        expect(router.visit.mock.calls[0]![1]).toMatchObject({ data: { roles: ['admin', 'petugas_tes'] } });
    });
});

describe('Pengaturan/Fitur', () => {
    const modules = [
        {
            name: 'Pendaftaran',
            label: 'Pendaftaran',
            description: 'Formulir',
            icon: 'clipboard',
            core: false,
            enabled: true,
            requires: [],
        },
        {
            name: 'Berkas',
            label: 'Berkas',
            description: '',
            icon: 'inbox',
            core: false,
            enabled: true,
            requires: ['Pendaftaran'],
        },
        {
            name: 'Pengaturan',
            label: 'Pengaturan',
            description: '',
            icon: 'cog',
            core: true,
            enabled: true,
            requires: [],
        },
    ];

    it('asks before saving and waits for the modules a feature needs', async () => {
        const user = userEvent.setup();
        setPage({ props: { t, modules, action: '/admin/pengaturan/fitur' } });
        render(<Fitur />);

        expect(screen.getByText('Selalu menyala')).toBeInTheDocument();
        await user.click(screen.getByRole('switch', { name: 'Pendaftaran' }));
        expect(screen.getByRole('switch', { name: 'Berkas' })).toBeDisabled();
        expect(screen.getByText('Bisa dinyalakan setelah fitur Pendaftaran menyala.')).toBeInTheDocument();

        await user.click(screen.getByRole('button', { name: 'Simpan Perubahan' }));
        const dialog = await screen.findByRole('alertdialog');
        expect(within(dialog).getByText('Simpan perubahan fitur?')).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();
        await user.click(within(dialog).getByRole('button', { name: 'Simpan Perubahan' }));

        await waitFor(() => expect(router.visit).toHaveBeenCalledTimes(1));
        expect(router.visit.mock.calls[0]![1]).toMatchObject({ data: { aktif: ['Berkas'] } });
    });
});

describe('Pengaturan/Server', () => {
    it('shows the overall state, the upload limit and every check', () => {
        setPage({
            props: {
                t,
                overall: 'ok',
                maxUpload: '10 MB',
                sections: [
                    { key: 'upload', rows: [{ label: 'upload_max_filesize', value: '10M', status: 'ok', hint: null }] },
                    { key: 'extensions', rows: [{ label: 'intl', value: 'ada', status: 'ok', hint: 'Untuk tanggal' }] },
                ],
            },
        });
        const { container } = render(<Server />);

        expect(screen.getByText('Semua pemeriksaan aman.')).toBeInTheDocument();
        expect(screen.getByText('10 MB')).toBeInTheDocument();
        expect(screen.getByRole('rowheader', { name: 'upload_max_filesize' })).toBeInTheDocument();
        expect(container.querySelector('#server-upload')).toHaveAttribute('open');
        expect(container.querySelector('#server-extensions')).not.toHaveAttribute('open');
    });
});
