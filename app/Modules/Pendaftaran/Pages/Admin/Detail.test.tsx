import { render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import Detail from './Detail';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    Pendaftar: {
        printCard: 'Cetak kartu',
        duplicateBadge: 'Mungkin data ganda',
        tabs: {
            data: 'Data',
            documents: 'Berkas',
            test: 'Tes',
            history: 'Riwayat',
            result: 'Hasil',
            reregistration: 'Daftar ulang',
            payment: 'Pembayaran',
            equipment: 'Perlengkapan',
        },
        sections: { statements: 'Pernyataan yang dijawab' },
        statements: { agreed: 'Dicentang', version: 'Versi {0}' },
        test: { pendingTitle: 'Jadwal tes akan diinformasikan', seat: 'Nomor kursi' },
        history: { reason: 'Alasan: {0}' },
        later: { title: 'Bagian ini segera hadir' },
        duplicates: {
            title: 'Mungkin data ganda',
            review: 'Sudah diperiksa',
            reviewTitle: 'Tandai sudah diperiksa?',
            note: 'Catatan',
            noteRequired: 'Tulis catatan hasil pemeriksaan.',
            save: 'Simpan',
            cancel: 'Batal',
        },
        privateLink: {
            renew: 'Buat tautan pribadi baru',
            renewTitle: 'Buat tautan pribadi baru?',
            renewConfirm: 'Buat tautan baru',
            title: 'Tautan pribadi',
            copy: 'Salin tautan',
            send: 'Kirim lewat WhatsApp',
        },
        whatsapp: { title: 'Kirim pesan WhatsApp', noNumber: 'Nomor WhatsApp utama belum diisi.' },
    },
    Status: { applicant: { registered: 'Terdaftar' }, payment: { belum_bayar: 'Belum bayar' } },
    Pesan: {
        tab: 'Pesan',
        tabIntro: 'Pesan WhatsApp untuk anak ini, yang terbaru di atas.',
        tabEmpty: 'Belum ada pesan WhatsApp untuk anak ini',
        tabSend: 'Kirim pesan ke anak ini',
        tabHistory: 'Lihat pengirimannya',
        retry: 'Kirim ulang',
        retryFor: 'Kirim ulang pesan untuk {0}',
        sentAt: 'Terkirim {0}',
    },
};

const message = (id: number, status: string, overrides: Record<string, unknown> = {}) => ({
    id,
    name: 'Ahmad Fauzi',
    number: '2711007',
    phone: '••••••••7890',
    template: 'Pendaftaran diterima',
    status,
    statusLabel: status === 'failed' ? 'Gagal' : 'Terkirim',
    attempts: 1,
    error: status === 'failed' ? 'Nomor tidak terdaftar di WhatsApp' : null,
    createdAt: '2 Januari 2027, 08.00 WIB',
    scheduledAt: null,
    nextAttemptAt: null,
    sentAt: status === 'sent' ? '2 Januari 2027, 08.01 WIB' : null,
    deliveredAt: null,
    readAt: null,
    retryUrl: status === 'failed' ? `/admin/pesan/${id}/kirim-ulang` : null,
    batchUrl: '/admin/pesan/riwayat/3',
    registrationUrl: '/admin/pendaftar/7',
    ...overrides,
});

const changes = { editUrl: null, classChange: null, waveChange: null, statusChange: null, deleteAction: null };

function props(overrides: Record<string, unknown> = {}) {
    return {
        ...sharedProps({ t }),
        title: 'Ahmad Fauzi',
        registration: {
            id: 7,
            number: '2711007',
            name: 'Ahmad Fauzi',
            className: 'Kelas Reguler',
            waveName: 'Gelombang 1',
            academicYear: '2027/2028',
            cancelled: false,
            possibleDuplicate: false,
        },
        areas: [{ key: 'registration', group: 'applicant', status: 'registered', label: 'Pendaftaran' }],
        sections: [
            {
                key: 'student',
                title: 'Data calon murid',
                rows: [
                    { label: 'NIK', value: '3319••••••••0001', mono: true },
                    { label: 'NISN', value: '' },
                ],
            },
        ],
        statements: [{ id: 1, text: 'Data yang saya isi benar.', version: 2, agreed: true, answeredAt: '' }],
        documents: null,
        test: { status: 'unscheduled', schedule: null, pending: true, manageUrl: null, manageLabel: null },
        history: [
            {
                id: 1,
                area: 'class',
                label: 'Kelas',
                from: 'Kelas Reguler',
                to: 'Kelas Tahfidz',
                reason: 'Permintaan orang tua',
                by: 'Siti',
                at: '2 Januari 2027, 08.00 WIB',
            },
        ],
        later: [
            { key: 'result', group: 'result', status: 'none' },
            { key: 'payment', group: 'payment', status: 'belum_bayar' },
        ],
        changes,
        duplicates: [],
        privateLink: null,
        messages: null,
        whatsapp: {
            phone: '0812-3456-7890',
            links: [{ key: 'number', label: 'Nomor pendaftaran', url: 'https://wa.me/6281234567890?text=Halo' }],
        },
        links: {
            back: '/admin/pendaftar',
            privateLink: '/admin/pendaftar/7/tautan',
            reviewDuplicate: null,
            card: '/admin/pendaftar/7/kartu',
        },
        ...overrides,
    };
}

beforeEach(() => {
    router.post.mockReset();
    router.visit.mockReset();
    router.replaceProp.mockReset();
    window.location.hash = '';
});
afterEach(() => resetPage());

describe('Pendaftaran/Admin/Detail', () => {
    it('shows the header, the Data tab and the WhatsApp and card buttons', () => {
        setPage({ props: props() });
        render(<Detail />);

        expect(screen.getByText('2711007')).toBeInTheDocument();
        expect(screen.getByText('Terdaftar')).toBeInTheDocument();
        expect(screen.getByText('3319••••••••0001')).toBeInTheDocument();
        expect(screen.getByText('Data yang saya isi benar.')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'Cetak kartu' })).toHaveAttribute('href', '/admin/pendaftar/7/kartu');
        expect(screen.getByRole('link', { name: 'Cetak kartu' })).toHaveAttribute('target', '_blank');
        expect(screen.getByRole('link', { name: 'Nomor pendaftaran' })).toHaveAttribute(
            'href',
            'https://wa.me/6281234567890?text=Halo',
        );
        expect(screen.getAllByRole('tab').map((tab) => tab.textContent)).toEqual([
            'Data',
            'Tes',
            'Riwayat',
            'Hasil',
            'Pembayaran',
        ]);
    });

    it('opens the test, history and later tabs', async () => {
        const u = userEvent.setup();
        setPage({ props: props() });
        render(<Detail />);

        await u.click(screen.getByRole('tab', { name: 'Tes' }));
        expect(screen.getByText('Jadwal tes akan diinformasikan')).toBeInTheDocument();

        await u.click(screen.getByRole('tab', { name: 'Riwayat' }));
        expect(screen.getByText('Kelas Tahfidz')).toBeInTheDocument();
        expect(screen.getByText('Alasan: Permintaan orang tua')).toBeInTheDocument();

        await u.click(screen.getByRole('tab', { name: 'Pembayaran' }));
        expect(screen.getByText('Bagian ini segera hadir')).toBeInTheDocument();
        expect(screen.getByText('Belum bayar')).toBeInTheDocument();
        expect(window.location.hash).toBe('#pembayaran');
    });

    it('links the Tes tab to the applicant schedule page when the user may change it', async () => {
        const u = userEvent.setup();
        setPage({
            props: props({
                test: {
                    status: 'unscheduled',
                    schedule: null,
                    pending: false,
                    manageUrl: '/admin/pendaftar/7/tes',
                    manageLabel: 'Beri jadwal tes',
                },
            }),
        });
        render(<Detail />);

        await u.click(screen.getByRole('tab', { name: 'Tes' }));
        expect(screen.getByRole('link', { name: 'Beri jadwal tes' })).toHaveAttribute('href', '/admin/pendaftar/7/tes');
    });

    it('asks before making a new private link', async () => {
        const u = userEvent.setup();
        setPage({ props: props() });
        render(<Detail />);

        await u.click(screen.getByRole('button', { name: 'Buat tautan pribadi baru' }));
        const dialog = await screen.findByRole('alertdialog', { name: 'Buat tautan pribadi baru?' });
        expect(router.post).not.toHaveBeenCalled();
        await u.click(within(dialog).getByRole('button', { name: 'Buat tautan baru' }));
        await waitFor(() =>
            expect(router.post).toHaveBeenCalledWith('/admin/pendaftar/7/tautan', {}, { preserveScroll: true }),
        );
    });

    it('shows a new private link once and wipes it from the history', () => {
        setPage({
            props: props({
                privateLink: { url: 'http://localhost/tautan/abc', whatsapp: 'https://wa.me/6281234567890?text=x' },
            }),
        });
        render(<Detail />);

        expect(screen.getByText('http://localhost/tautan/abc')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'Kirim lewat WhatsApp' })).toHaveAttribute(
            'href',
            'https://wa.me/6281234567890?text=x',
        );
        expect(router.replaceProp).toHaveBeenCalledWith('privateLink', null);
    });

    it('hides edit actions for view-only users', () => {
        setPage({
            props: props({
                whatsapp: null,
                links: { back: '/admin/pendaftar', privateLink: null, reviewDuplicate: null, card: null },
            }),
        });
        render(<Detail />);

        expect(screen.queryByRole('button', { name: 'Buat tautan pribadi baru' })).not.toBeInTheDocument();
        expect(screen.queryByRole('link', { name: 'Cetak kartu' })).not.toBeInTheDocument();
        expect(screen.getByText('Nomor WhatsApp utama belum diisi.')).toBeInTheDocument();
    });

    it('lists possible duplicates and needs a note to mark them checked', async () => {
        const u = userEvent.setup();
        setPage({
            props: props({
                registration: { ...props().registration, possibleDuplicate: true },
                duplicates: [
                    { id: 3, number: '2711003', name: 'Ahmad Fauzi', reasons: ['NIK sama'], url: '/admin/pendaftar/3' },
                ],
                links: { ...props().links, reviewDuplicate: '/admin/pendaftar/7/data-ganda' },
            }),
        });
        render(<Detail />);

        const alert = screen.getByRole('alert');
        expect(within(alert).getByRole('link', { name: /2711003/ })).toHaveAttribute('href', '/admin/pendaftar/3');
        expect(within(alert).getByText('NIK sama')).toBeInTheDocument();

        await u.click(within(alert).getByRole('button', { name: 'Sudah diperiksa' }));
        const dialog = await screen.findByRole('dialog', { name: 'Tandai sudah diperiksa?' });
        await u.click(within(dialog).getByRole('button', { name: 'Simpan' }));
        expect(await within(dialog).findByText('Tulis catatan hasil pemeriksaan.')).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();

        await u.type(within(dialog).getByRole('textbox', { name: /Catatan/ }), 'Anak berbeda');
        await u.click(within(dialog).getByRole('button', { name: 'Simpan' }));
        await waitFor(() => expect(router.visit).toHaveBeenCalledTimes(1));
        expect(router.visit.mock.calls[0]![0]).toBe('/admin/pendaftar/7/data-ganda');
        expect(router.visit.mock.calls[0]![1]).toMatchObject({ method: 'post', data: { note: 'Anak berbeda' } });
    });

    it('shows the Pesan tab only with the module on and the permission', async () => {
        const u = userEvent.setup();
        setPage({
            props: props({
                messages: {
                    items: [message(11, 'failed'), message(10, 'sent')],
                    connected: true,
                    links: { send: '/admin/pesan?pilih=7', history: '/admin/pesan/riwayat' },
                },
            }),
        });
        render(<Detail />);

        expect(screen.getAllByRole('tab').map((tab) => tab.textContent)).toEqual([
            'Data',
            'Tes',
            'Riwayat',
            'Pesan',
            'Hasil',
            'Pembayaran',
        ]);
        await u.click(screen.getByRole('tab', { name: 'Pesan' }));
        expect(window.location.hash).toBe('#pesan');
        expect(screen.getByText('Nomor tidak terdaftar di WhatsApp')).toBeInTheDocument();
        expect(screen.getByText('Terkirim 2 Januari 2027, 08.01 WIB')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'Kirim pesan ke anak ini' })).toHaveAttribute(
            'href',
            '/admin/pesan?pilih=7',
        );
        expect(screen.getAllByRole('link', { name: 'Lihat pengirimannya' })).toHaveLength(2);
        // The existing WhatsApp buttons stay.
        expect(screen.getByRole('link', { name: 'Nomor pendaftaran' })).toBeInTheDocument();

        expect(screen.getAllByRole('button', { name: /Kirim ulang/ })).toHaveLength(1);
        await u.click(screen.getByRole('button', { name: 'Kirim ulang pesan untuk Ahmad Fauzi' }));
        expect(router.post).toHaveBeenCalledWith(
            '/admin/pesan/11/kirim-ulang',
            { dari: 'pendaftar' },
            expect.objectContaining({ preserveScroll: true }),
        );
    });

    it('opens the Pesan tab from the address and shows the empty state', () => {
        window.location.hash = '#pesan';
        setPage({
            props: props({
                messages: {
                    items: [],
                    connected: false,
                    links: { send: '/admin/pesan?pilih=7', history: '/admin/pesan/riwayat' },
                },
            }),
        });
        render(<Detail />);

        expect(screen.getByRole('tab', { name: 'Pesan' })).toHaveAttribute('aria-selected', 'true');
        expect(screen.getByText('Belum ada pesan WhatsApp untuk anak ini')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'Kirim pesan ke anak ini' })).toBeInTheDocument();
    });
});
