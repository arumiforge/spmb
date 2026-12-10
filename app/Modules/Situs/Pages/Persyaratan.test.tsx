import { render, screen, within } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';

import Persyaratan from './Persyaratan';
import { doc, links, paper, persyaratanProps } from './situs/test-fixtures';

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown>, flash: {} as Record<string, unknown> }));

vi.mock('@inertiajs/react', () => ({
    usePage: () => page,
    router: { on: vi.fn(() => () => {}) },
    Head: () => null,
    Link: ({ children, ...props }: { children: React.ReactNode }) => <a {...props}>{children}</a>,
}));

function show(...args: Parameters<typeof persyaratanProps>) {
    page.props = persyaratanProps(...args) as unknown as Record<string, unknown>;

    return render(<Persyaratan />);
}

describe('Situs/Persyaratan', () => {
    beforeEach(() => {
        page.flash = {};
    });

    it('shows the crumbs, the one h1, the academic year and the intro', () => {
        show();

        const crumbs = screen.getByRole('navigation', { name: 'Breadcrumb' });
        expect(within(crumbs).getByRole('link', { name: 'Beranda' })).toHaveAttribute('href', '/');
        expect(crumbs).toHaveTextContent('Persyaratan Pendaftaran');
        expect(screen.getAllByRole('heading', { level: 1 })).toHaveLength(1);
        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent('Persyaratan Pendaftaran');
        expect(screen.getByText('Tahun Ajaran 2027/2028')).toBeInTheDocument();
        expect(screen.getByText(/Siapkan berkas berikut sebelum mendaftar/)).toBeInTheDocument();
    });

    it('groups uploads and paper originals with their rules', () => {
        show({
            documents: [
                doc({ description: 'Halaman depan yang memuat nama anak.' }),
                doc({
                    id: 2,
                    name: 'Rapor Kelas 6',
                    inForm: false,
                    mayFollow: true,
                    formats: 'PDF',
                    maxSize: '512 KB',
                    template: { url: '/berkas/contoh/rapor', label: 'Unduh contoh surat' },
                }),
                paper(),
                paper({ id: 91, name: 'Ijazah asli', due: 'reregistration', required: false }),
            ],
        });

        const uploads = within(screen.getByTestId('berkas-unggah'));
        const [kk, rapor] = uploads.getAllByTestId('document-card') as [HTMLElement, HTMLElement];
        expect(uploads.getByRole('heading', { level: 2 })).toHaveTextContent('Berkas yang diunggah');
        expect(kk).toHaveTextContent('Kartu Keluarga');
        expect(kk).toHaveTextContent('Wajib');
        expect(kk).toHaveTextContent('Diunggah di formulir');
        expect(kk).toHaveTextContent('Format JPG, PNG, PDF, paling besar 2 MB');
        expect(kk).toHaveTextContent('Halaman depan yang memuat nama anak.');
        expect(rapor).toHaveTextContent('Diunggah di Cek Status');
        expect(rapor).toHaveTextContent('Boleh menyusul');
        expect(rapor).toHaveTextContent('Format PDF, paling besar 512 KB');
        const template = within(rapor).getByRole('link', { name: 'Unduh contoh surat' });
        expect(template).toHaveAttribute('href', '/berkas/contoh/rapor');
        expect(template).toHaveAttribute('download');

        const originals = within(screen.getByTestId('dokumen-asli'));
        const [akta, ijazah] = originals.getAllByTestId('document-card');
        expect(originals.getByRole('heading', { level: 2 })).toHaveTextContent('Dokumen asli yang dibawa');
        expect(akta).toHaveTextContent('Dibawa saat pendaftaran');
        expect(ijazah).toHaveTextContent('Dibawa saat daftar ulang');
        expect(ijazah).toHaveTextContent('Tidak wajib');
        expect(ijazah).not.toHaveTextContent('paling besar');
    });

    it('leaves out a group without documents', () => {
        show({ documents: [doc()] });

        expect(screen.getByTestId('berkas-unggah')).toBeInTheDocument();
        expect(screen.queryByTestId('dokumen-asli')).not.toBeInTheDocument();
    });

    it('lists the steps with upload and card while Berkas and Kartu are on', () => {
        show();

        const steps = within(screen.getByTestId('requirement-steps')).getAllByRole('listitem');
        expect(steps.map((step) => step.textContent)).toEqual([
            '1Siapkan berkas yang diminta di atas.',
            '2Isi formulir pendaftaran online, atau datang langsung ke sekolah untuk dibantu panitia.',
            '3Simpan nomor pendaftaran dan tautan pribadi yang muncul setelah mendaftar.',
            '4Pantau pemeriksaan berkas di halaman Cek Status. Unggah ulang jika panitia memintanya.',
            '5Unduh dan cetak kartu pendaftaran.',
            '6Ikuti tes sesuai jadwal yang diumumkan panitia.',
        ]);
    });

    it('shows the empty state and the shorter steps without documents', () => {
        show({ documents: [], berkasOn: false, kartuOn: false });

        expect(screen.getByTestId('documents-empty')).toHaveTextContent('Daftar berkas belum diumumkan');
        expect(screen.queryByTestId('document-card')).not.toBeInTheDocument();
        const steps = within(screen.getByTestId('requirement-steps')).getAllByRole('listitem');
        expect(steps).toHaveLength(4);
        expect(steps[0]).toHaveTextContent('Siapkan data diri calon murid');
        expect(screen.getByTestId('requirement-steps')).not.toHaveTextContent('Unduh dan cetak kartu');
    });

    it('offers register, schedule and Cek Status', () => {
        show();

        expect(screen.getByTestId('action-register')).toHaveAttribute('href', '/daftar');
        expect(screen.getByTestId('action-schedule')).toHaveAttribute('href', '/jadwal');
        expect(screen.getByTestId('action-check-status')).toHaveAttribute('href', '/cek-status');
    });

    it('leaves out the actions of closed or switched-off pages', () => {
        show({ links: links({ register: null, checkStatus: null }) });

        expect(screen.queryByTestId('action-register')).not.toBeInTheDocument();
        expect(screen.queryByTestId('action-check-status')).not.toBeInTheDocument();
        expect(screen.getByTestId('action-schedule')).toBeInTheDocument();
    });

    it('leaves out the academic year before one exists', () => {
        show({ academicYear: '' });

        expect(screen.queryByText(/Tahun Ajaran/)).not.toBeInTheDocument();
    });

    it('reads right to left in Arabic', () => {
        page.props = persyaratanProps({}, { ar: true }) as unknown as Record<string, unknown>;
        render(
            <div dir="rtl">
                <Persyaratan />
            </div>,
        );

        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent('شروط التسجيل');
        expect(screen.getByTestId('action-register')).toHaveTextContent('سجّل الآن');
        expect(screen.getAllByTestId('document-card')[0]!.querySelector('bdi')).toHaveTextContent('Kartu Keluarga');
    });
});
