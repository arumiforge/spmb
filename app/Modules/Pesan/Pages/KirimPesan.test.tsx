import { render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import KirimPesan from './KirimPesan';
import type { Fallback, PickedChild, Preview } from './kirim/types';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    Pesan: {
        next: 'Lanjut',
        back: 'Kembali',
        cancel: 'Batal',
        templateNeeded: 'Pilih templat pesan yang menyala.',
        recipientsNeeded: 'Pilih paling sedikit satu anak.',
        modeFilter: 'Menurut pilihan',
        modePick: 'Pilih anak',
        searchLabel: 'Cari anak',
        pickFor: 'Pilih {0}',
        unpick: 'Hapus {0} dari penerima',
        pickedTitle: 'Anak yang dipilih ({0})',
        previewFor: 'Contoh untuk {0} ({1})',
        sendNow: 'Kirim sekarang',
        sendLater: 'Kirim pada',
        sendAt: 'Tanggal dan jam kirim',
        sendButton: 'Kirim pesan',
        scheduleButton: 'Jadwalkan pesan',
        confirmTitle: 'Kirim pesan ke {0} orang tua?',
        confirmLater: 'Jadwalkan pesan ke {0} orang tua?',
        confirmText: 'Templat "{0}". Pesan yang sudah dikirim tidak bisa ditarik kembali.',
        confirmLaterText: 'Templat "{0}", dikirim pada {1}.',
        confirmSend: 'Ya, kirim',
        confirmSchedule: 'Ya, jadwalkan',
        openWhatsApp: 'Buka WhatsApp',
        openWhatsAppFor: 'Buka WhatsApp untuk {0}',
        page: 'Halaman {0} dari {1}',
        nextPage: 'Berikutnya',
        templateNone: 'Belum ada templat yang menyala',
        templateLink: 'Buka Templat Pesan',
    },
    PesanStatus: {
        noProvider: { title: 'Layanan WhatsApp belum tersambung' },
        fake: 'Mode uji coba: pesan tidak benar-benar dikirim.',
    },
};

const preview: Preview = {
    total: 3,
    valid: 2,
    skipped: 1,
    example: {
        name: 'Ahmad Fauzi',
        number: '2711007',
        phone: '6281234567890',
        body: 'Halo Bapak/Ibu dari Ahmad Fauzi',
    },
};

const fallback: Fallback = {
    data: [
        {
            id: 7,
            name: 'Ahmad Fauzi',
            number: '2711007',
            phone: '0812-3456-7890',
            url: 'https://wa.me/6281234567890?text=Halo',
        },
        { id: 8, name: 'Budi Santoso', number: '2711008', phone: null, url: null },
    ],
    page: 1,
    lastPage: 2,
    total: 21,
};

const ahmad: PickedChild = { id: 7, name: 'Ahmad Fauzi', number: '2711007', className: 'Reguler', hasNumber: true };
const budi: PickedChild = { id: 8, name: 'Budi Santoso', number: '2711008', className: 'Reguler', hasNumber: false };

function props(overrides: Record<string, unknown> = {}) {
    return {
        ...sharedProps({ t }),
        templates: [
            { id: 1, name: 'Pesan umum', body: 'Halo Bapak/Ibu dari {nama}', manual: true, event: null },
            { id: 2, name: 'Pendaftaran diterima', body: 'Terima kasih', manual: false, event: 'Pendaftaran diterima' },
        ],
        filters: [{ key: 'kelas', label: 'Kelas pilihan', options: [{ value: '1', label: 'Reguler' }] }],
        provider: { connected: true, fake: false, canSetUp: false },
        selection: { template: null, filters: {}, ids: [], picked: [] },
        preview: null,
        fallback: null,
        schedule: { min: '2027-02-01T08:05', timezone: 'WIB' },
        token: 'a'.repeat(32),
        links: {
            index: '/admin/pesan',
            send: '/admin/pesan',
            history: '/admin/pesan/riwayat',
            templates: '/admin/pengaturan/templat-pesan',
            provider: null,
        },
        ...overrides,
    };
}

/** router.get answers like the server: new props, then onSuccess. */
function answerGet(extra: Record<string, unknown>, base: Record<string, unknown> = {}) {
    router.get.mockImplementation(
        (_url: string, _data: unknown, options: { onSuccess?: () => void; onFinish?: () => void }) => {
            setPage({ props: props({ ...base, ...extra }) });
            options.onSuccess?.();
            options.onFinish?.();
        },
    );
}

beforeEach(() => {
    router.get.mockReset();
    router.post.mockReset();
});
afterEach(() => resetPage());

describe('Pesan/KirimPesan', () => {
    it('needs a template, then loads the preview of the chosen recipients', async () => {
        const u = userEvent.setup();
        setPage({ props: props() });
        render(<KirimPesan />);

        expect(screen.getByText(/^Pesan\.stepOf · Pesan\.steps\.template$/)).toBeInTheDocument();
        await u.click(screen.getByRole('button', { name: 'Lanjut' }));
        expect(screen.getByRole('alert')).toHaveTextContent('Pilih templat pesan yang menyala.');

        await u.click(screen.getByRole('radio', { name: /Pesan umum/ }));
        await u.click(screen.getByRole('button', { name: 'Lanjut' }));
        expect(screen.getByRole('radio', { name: 'Menurut pilihan' })).toBeChecked();
        expect(screen.getByRole('combobox', { name: 'Kelas pilihan' })).toBeInTheDocument();

        answerGet({ preview, selection: { template: 1, filters: {}, ids: [], picked: [] } });
        await u.click(screen.getByRole('button', { name: 'Lanjut' }));

        expect(router.get).toHaveBeenCalledWith(
            '/admin/pesan',
            { templat: '1' },
            expect.objectContaining({ only: ['selection', 'preview', 'fallback'], preserveState: true }),
        );
        expect(screen.getByText('Contoh untuk Ahmad Fauzi (2711007)')).toBeInTheDocument();
        expect(screen.getByText('Halo Bapak/Ibu dari Ahmad Fauzi')).toBeInTheDocument();
        const counts = screen.getByText('Pesan.previewValid').closest('div')!;
        expect(within(counts).getByText('2')).toBeInTheDocument();
    });

    it('sends now after a confirmation naming the count', async () => {
        const u = userEvent.setup();
        setPage({ props: props({ selection: { template: 1, filters: { kelas: '1' }, ids: [], picked: [] } }) });
        render(<KirimPesan />);

        await u.click(screen.getByRole('button', { name: 'Lanjut' }));
        answerGet({ preview, selection: { template: 1, filters: { kelas: '1' }, ids: [], picked: [] } });
        await u.click(screen.getByRole('button', { name: 'Lanjut' }));
        await u.click(screen.getByRole('button', { name: 'Lanjut' }));

        expect(screen.getByRole('radio', { name: /Kirim sekarang/ })).toBeChecked();
        await u.click(screen.getByRole('button', { name: 'Kirim pesan' }));
        const dialog = await screen.findByRole('alertdialog', { name: 'Kirim pesan ke 2 orang tua?' });
        expect(within(dialog).getByText(/Templat "Pesan umum"/)).toBeInTheDocument();
        await u.click(within(dialog).getByRole('button', { name: 'Ya, kirim' }));

        await waitFor(() => expect(router.post).toHaveBeenCalledTimes(1));
        expect(router.post.mock.calls[0]![0]).toBe('/admin/pesan');
        expect(router.post.mock.calls[0]![1]).toEqual({
            templat: '1',
            filter: { kelas: '1' },
            waktu: 'sekarang',
            kunci: 'a'.repeat(32),
        });
    });

    it('schedules for later with the chosen time', async () => {
        const u = userEvent.setup();
        setPage({ props: props({ selection: { template: 1, filters: {}, ids: [7], picked: [ahmad] } }) });
        render(<KirimPesan />);

        await u.click(screen.getByRole('button', { name: 'Lanjut' }));
        expect(screen.getByRole('radio', { name: 'Pilih anak' })).toBeChecked();
        answerGet({ preview, selection: { template: 1, filters: {}, ids: [7], picked: [ahmad] } });
        await u.click(screen.getByRole('button', { name: 'Lanjut' }));
        await u.click(screen.getByRole('button', { name: 'Lanjut' }));

        await u.click(screen.getByRole('radio', { name: /Kirim pada/ }));
        const input = screen.getByLabelText('Tanggal dan jam kirim');
        expect(input).toHaveAttribute('min', '2027-02-01T08:05');
        await u.clear(input);
        await u.type(input, '2027-02-03T09:30');
        await u.click(screen.getByRole('button', { name: 'Jadwalkan pesan' }));

        const dialog = await screen.findByRole('alertdialog', { name: 'Jadwalkan pesan ke 2 orang tua?' });
        expect(
            within(dialog).getByText('Templat "Pesan umum", dikirim pada 3 Februari 2027, 09.30 WIB.'),
        ).toBeInTheDocument();
        await u.click(within(dialog).getByRole('button', { name: 'Ya, jadwalkan' }));

        await waitFor(() => expect(router.post).toHaveBeenCalledTimes(1));
        expect(router.post.mock.calls[0]![1]).toEqual({
            templat: '1',
            pilih: '7',
            waktu: 'nanti',
            jadwal: '2027-02-03T09:30',
            kunci: 'a'.repeat(32),
        });
    });

    it('searches children, picks and removes them', async () => {
        const u = userEvent.setup();
        setPage({ props: props({ selection: { template: 1, filters: {}, ids: [], picked: [] } }) });
        const { rerender } = render(<KirimPesan />);

        await u.click(screen.getByRole('button', { name: 'Lanjut' }));
        await u.click(screen.getByRole('radio', { name: 'Pilih anak' }));
        await u.click(screen.getByRole('button', { name: 'Lanjut' }));
        expect(screen.getByRole('alert')).toHaveTextContent('Pilih paling sedikit satu anak.');
        expect(router.get).not.toHaveBeenCalled();

        answerGet({ found: [ahmad, budi], selection: { template: 1, filters: {}, ids: [], picked: [] } });
        await u.type(screen.getByRole('searchbox', { name: 'Cari anak' }), 'Ah');
        await waitFor(() => expect(router.get).toHaveBeenCalled());
        expect(router.get.mock.calls.at(-1)![1]).toEqual({ templat: '1', cari: 'Ah' });
        expect(router.get.mock.calls.at(-1)![2]).toMatchObject({ only: ['found'] });

        // The test double does not re-render the page on new props as Inertia does.
        rerender(<KirimPesan />);
        await u.click(await screen.findByRole('button', { name: 'Pilih Ahmad Fauzi' }));
        await u.click(screen.getByRole('button', { name: 'Pilih Budi Santoso' }));
        expect(screen.getByText('Anak yang dipilih (2)')).toBeInTheDocument();
        expect(screen.getByRole('button', { name: 'Pilih Ahmad Fauzi' })).toBeDisabled();
        expect(screen.getAllByText('Pesan.noNumberBadge').length).toBeGreaterThan(0);

        await u.click(screen.getByRole('button', { name: 'Hapus Ahmad Fauzi dari penerima' }));
        expect(screen.getByText('Anak yang dipilih (1)')).toBeInTheDocument();
    });

    it('lists ready-made WhatsApp links when no provider is connected', async () => {
        const u = userEvent.setup();
        const base = {
            provider: { connected: false, fake: false, canSetUp: false },
            selection: { template: 1, filters: {}, ids: [], picked: [] },
        };
        setPage({ props: props(base) });
        render(<KirimPesan />);

        expect(screen.getByText('Layanan WhatsApp belum tersambung')).toBeInTheDocument();
        await u.click(screen.getByRole('button', { name: 'Lanjut' }));
        answerGet({ preview, fallback }, base);
        await u.click(screen.getByRole('button', { name: 'Lanjut' }));

        expect(screen.getByRole('link', { name: 'Buka WhatsApp untuk Ahmad Fauzi' })).toHaveAttribute(
            'href',
            'https://wa.me/6281234567890?text=Halo',
        );
        expect(screen.getByText('Pesan.noNumber')).toBeInTheDocument();
        expect(screen.getByText('Halaman 1 dari 2')).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: 'Lanjut' })).toBeNull();

        await u.click(screen.getByRole('button', { name: 'Berikutnya' }));
        expect(router.get.mock.calls.at(-1)![1]).toEqual({ templat: '1', halaman: 2 });
        expect(router.get.mock.calls.at(-1)![2]).toMatchObject({ only: ['fallback'] });
    });

    it('says when the fake driver is on and opens the step of a server error', () => {
        setPage({
            props: props({
                provider: { connected: true, fake: true, canSetUp: true },
                selection: { template: 1, filters: {}, ids: [], picked: [] },
                preview,
                errors: { jadwal: 'Waktu kirim harus nanti, bukan sekarang atau yang sudah lewat.' },
            }),
        });
        render(<KirimPesan />);

        expect(screen.getByText('Mode uji coba: pesan tidak benar-benar dikirim.')).toBeInTheDocument();
        expect(screen.getByRole('alert')).toHaveTextContent('Waktu kirim harus nanti');
        expect(screen.getByRole('button', { name: 'Kirim pesan' })).toBeInTheDocument();
    });

    it('points to the templates page when no template is switched on', () => {
        setPage({ props: props({ templates: [] }) });
        render(<KirimPesan />);

        expect(screen.getByText('Belum ada templat yang menyala')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'Buka Templat Pesan' })).toHaveAttribute(
            'href',
            '/admin/pengaturan/templat-pesan',
        );
        expect(screen.queryByRole('button', { name: 'Lanjut' })).toBeNull();
    });
});
