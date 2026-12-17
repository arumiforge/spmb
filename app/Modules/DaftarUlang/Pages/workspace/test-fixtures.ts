/** Test data for the re-registration pages (tests only). */
import { sharedProps } from '@/components/admin/test-props';

import type { InProgressRow } from '../cari/types';
import type { CariProps } from '../cari/types';
import type { OriginalRow, WorkspaceProps } from './types';

/** A part of DaftarUlang.php and Status.php, enough for the tests to read real sentences. */
export const translations = {
    App: { dashboard: 'Dasbor' },
    Status: {
        reregistration: {
            belum: 'Belum daftar ulang',
            dalam_proses: 'Sedang diproses',
            sudah: 'Sudah daftar ulang',
            mengundurkan_diri: 'Mengundurkan diri',
            batal: 'Batal',
        },
        administration: { belum_lengkap: 'Belum lengkap', lengkap: 'Lengkap', ditutup: 'Ditutup' },
        interview: { belum: 'Belum wawancara', selesai: 'Selesai' },
        document: { belum: 'Belum diserahkan', diterima: 'Diterima' },
    },
    DaftarUlang: {
        tabs: { summary: 'Ringkasan', documents: 'Berkas Asli' },
        placeholder: { title: '{0} segera hadir', text: 'Bagian ini sedang disiapkan.' },
        lookup: {
            title: 'Cari murid',
            scanIntro: 'Arahkan kamera ke kode QR di kartu pendaftaran, atau ketik nomor pendaftaran.',
            label: 'Nomor pendaftaran atau kode kartu',
            help: 'Alat pemindai USB juga bisa dipakai.',
            button: 'Cari',
            required: 'Ketik nomor pendaftaran atau pindai kartu dulu.',
        },
        camera: {
            start: 'Nyalakan kamera',
            stop: 'Matikan kamera',
            starting: 'Menyalakan kamera…',
            none: 'Kamera tidak bisa dipakai di perangkat ini.',
            denied: 'Kamera belum diizinkan.',
            video: 'Gambar dari kamera',
        },
        inProgress: {
            title: 'Sedang diproses',
            intro: 'Daftar ulang tahun ini yang belum selesai.',
            emptyTitle: 'Tidak ada yang sedang diproses',
            emptyText: 'Daftar ulang yang sudah dimulai akan muncul di sini.',
            startedAt: 'Dimulai {0}',
            resume: 'Lanjutkan',
            resumeFor: 'Lanjutkan daftar ulang {0}',
        },
        workspace: {
            placedClass: 'Diterima di',
            statuses: 'Status per bagian',
            findOther: 'Cari murid lain',
            detail: 'Lihat data pendaftar',
            notEligible: 'Anak ini belum bisa daftar ulang.',
            unknownTab: 'Bagian ini belum bisa ditampilkan.',
        },
        summary: {
            title: 'Status daftar ulang',
            status: 'Status',
            started: 'Dimulai',
            confirmed: 'Dikonfirmasi',
            proofNumber: 'Nomor bukti',
            exceptionReason: 'Alasan pengecualian:',
            stopReason: 'Alasan:',
        },
        blockers: {
            title: 'Yang belum selesai',
            intro: 'Semua hal ini perlu selesai sebelum daftar ulang dikonfirmasi.',
            none: 'Semua sudah lengkap. Daftar ulang bisa dikonfirmasi.',
        },
        actions: { title: 'Tindakan' },
        notes: {
            title: 'Catatan petugas',
            label: 'Catatan',
            help: 'Hanya terlihat oleh petugas.',
            save: 'Simpan catatan',
        },
        whoBy: 'oleh {0}, {1}',
        whoAt: '{0}',
        start: 'Mulai daftar ulang',
        confirm: 'Konfirmasi daftar ulang',
        confirmException: 'Konfirmasi dengan pengecualian',
        confirmTitle: 'Konfirmasi daftar ulang {0}?',
        confirmText: 'Status daftar ulang menjadi "Sudah daftar ulang" dan nomor bukti dibuat.',
        confirmBlocked: 'Selesaikan dulu yang belum, atau minta Admin Sekolah mengonfirmasi dengan pengecualian.',
        exceptionTitle: 'Konfirmasi daftar ulang {0} dengan pengecualian?',
        exceptionText: 'Masih ada yang belum selesai:',
        exceptionSubmit: 'Konfirmasi',
        withdraw: 'Mengundurkan diri',
        withdrawTitle: 'Catat {0} mengundurkan diri?',
        withdrawText: 'Daftar ulang dihentikan.',
        cancel: 'Batalkan daftar ulang',
        cancelTitle: 'Batalkan daftar ulang {0}?',
        cancelText: 'Daftar ulang dihentikan.',
        reopen: 'Buka lagi',
        reopenTitle: 'Buka lagi daftar ulang {0}?',
        reopenText: 'Status kembali menjadi "Sedang diproses".',
        interviewException: 'Kecualikan wawancara',
        interviewExceptionTitle: 'Kecualikan wawancara {0}?',
        interviewExceptionText: 'Wawancara orang tua tidak lagi menghalangi konfirmasi daftar ulang.',
        proof: 'Unduh bukti',
        closedHint: 'Daftar ulang ini sudah selesai.',
        cancelButton: 'Batal',
        reasonLabel: 'Alasan',
        reasonHelp: 'Paling sedikit {0} huruf.',
        reasonRequired: 'Tulis alasan, paling sedikit {0} huruf.',
        reasonTooLong: 'Alasan paling banyak {0} huruf.',
        originals: {
            title: 'Berkas asli',
            progress: '{0} dari {1} berkas wajib sudah diterima.',
            noneRequired: 'Tidak ada berkas wajib.',
            empty: 'Belum ada jenis berkas.',
            readOnly: 'Daftar ulang ini dihentikan, jadi berkas asli tidak bisa dicatat.',
            required: 'Wajib',
            optional: 'Tidak wajib',
            berkas: 'Saat pendaftaran:',
            paperAt: 'kertas diterima {0}',
            notYet: 'Berkas asli belum diterima.',
            receivedBy: 'Berkas asli diterima {0}.',
            returnedBy: 'Dikembalikan ke orang tua {0}.',
            note: 'Catatan',
            noteHelp: 'Tidak wajib.',
            noteButton: 'Catatan',
            noteFor: 'Catatan untuk {0}',
            noteTitle: 'Catatan berkas {0}',
            noteSave: 'Simpan catatan',
            noteTooLong: 'Catatan paling banyak {0} huruf.',
            receive: 'Terima',
            receiveFor: 'Terima berkas asli {0}',
            return: 'Kembalikan',
            returnFor: 'Kembalikan berkas asli {0}',
            clear: 'Batalkan catatan',
            clearFor: 'Batalkan catatan berkas {0}',
            clearTitle: 'Batalkan catatan berkas {0}?',
            clearText: 'Catatan berkas ini dihapus.',
        },
    },
};

export function originalRow(overrides: Partial<OriginalRow> = {}): OriginalRow {
    return {
        typeId: 3,
        name: 'Akta Kelahiran',
        required: true,
        paper: false,
        berkas: { status: 'diterima', received: null },
        received: null,
        returned: null,
        note: '',
        recorded: false,
        ...overrides,
    };
}

const base = '/admin/daftar-ulang/7';

export function workspaceProps(overrides: Partial<WorkspaceProps> = {}): WorkspaceProps & Record<string, unknown> {
    return {
        ...sharedProps({ t: translations }),
        registration: {
            id: 7,
            number: '2711007',
            name: 'Ahmad Fauzi',
            className: 'Kelas Reguler',
            waveName: 'Gelombang 1',
            academicYear: '2027/2028',
            placedClass: 'Kelas Tahfidz',
        },
        eligible: true,
        notice: null,
        statuses: [
            { label: 'Daftar ulang', group: 'reregistration', status: 'dalam_proses' },
            { label: 'Berkas asli', group: 'administration', status: 'belum_lengkap' },
            { label: 'Wawancara', group: 'interview', status: 'belum' },
        ],
        reregistration: {
            status: 'dalam_proses',
            exceptionReason: null,
            started: { at: '1 Maret 2027, 08.00 WIB', by: 'Ani Wijaya' },
            confirmed: null,
            proofNumber: null,
            notes: '',
        },
        blockers: ['Berkas asli wajib belum diterima: Akta Kelahiran.', 'Wawancara orang tua belum selesai.'],
        originals: [
            originalRow(),
            originalRow({
                typeId: 4,
                name: 'Piagam',
                required: false,
                berkas: { status: 'belum', received: null },
                received: { at: '1 Maret 2027, 08.05 WIB', by: 'Ani Wijaya' },
                recorded: true,
                note: 'Asli ditunjukkan',
            }),
        ],
        tabs: [
            {
                key: 'pembayaran',
                component: 'placeholder',
                label: 'Pembayaran',
                props: { area: 'Pembayaran', group: 'payment', status: 'belum_bayar' },
            },
        ],
        access: { approve: false },
        limits: { reasonMin: 5, reasonMax: 255, notesMax: 2000, noteMax: 255 },
        links: {
            lookup: '/admin/daftar-ulang',
            detail: `/admin/pendaftar/7`,
            start: null,
            confirm: `${base}/konfirmasi`,
            withdraw: `${base}/mundur`,
            cancel: `${base}/batal`,
            reopen: null,
            notes: `${base}/catatan`,
            interviewException: null,
            proof: null,
            originals: `${base}/berkas`,
        },
        ...overrides,
    };
}

export function inProgressRow(overrides: Partial<InProgressRow> = {}): InProgressRow {
    return {
        id: 7,
        number: '2711007',
        name: 'Ahmad Fauzi',
        className: 'Kelas Reguler',
        waveName: 'Gelombang 1',
        startedAt: '1 Maret 2027, 08.00 WIB',
        url: '/admin/daftar-ulang/7',
        ...overrides,
    };
}

export function cariProps(overrides: Partial<CariProps> = {}): CariProps & Record<string, unknown> {
    return {
        ...sharedProps({ t: translations }),
        inProgress: [inProgressRow()],
        limits: { input: 300 },
        links: { find: '/admin/daftar-ulang/cari' },
        ...overrides,
    };
}
