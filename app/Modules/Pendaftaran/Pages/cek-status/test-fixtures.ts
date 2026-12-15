/** Test data for the applicant pages (tests only). */
import { sharedProps } from '@/components/admin/test-props';
import { siteChrome } from '@/components/public/fixtures';

import type {
    AdmissionResult,
    ApplicantDocument,
    CekStatusDataProps,
    CekStatusProps,
    CekStatusUbahProps,
} from './types';

/** A part of CekStatus.php, enough for the tests to read real sentences. */
export const translations = {
    App: { home: 'Beranda' },
    CekStatus: {
        crumb: 'Cek Status',
        title: 'Cek Status Pendaftaran',
        number: 'Nomor pendaftaran',
        numberHelp: 'Contoh: {0}',
        birthDate: 'Tanggal lahir',
        submit: 'Cek status',
        checking: 'Sedang mencari...',
        numberNeeded: 'Tulis nomor pendaftaran.',
        birthNeeded: 'Pilih tanggal lahir calon murid.',
        dataTitle: 'Status Pendaftaran',
        greeting: 'Halo, {0}',
        areas: {
            registration: 'Pendaftaran',
            documents: 'Berkas',
            test: 'Tes',
            result: 'Hasil seleksi',
            payment: 'Pembayaran',
            equipment: 'Perlengkapan',
        },
        later: 'Belum ada',
        needsReplacing: 'Perlu diganti',
        staffNote: 'Catatan panitia: {0}',
        replace: 'Ganti berkas',
        upload: 'Unggah berkas',
        tooLarge: 'Ukuran berkas lebih dari {0}.',
        wrongType: 'Jenis berkas belum bisa dipakai. Pakai {0}.',
        cardDownload: 'Unduh kartu pendaftaran',
        cardWaits: 'Kartu bisa diunduh setelah data diperiksa panitia.',
        cardCancelled: 'Pendaftaran ini dibatalkan, jadi kartu tidak bisa diunduh.',
        testPending: 'Jadwal tes akan diinformasikan.',
        testNone: 'Belum ada jadwal tes.',
        scoresTitle: 'Nilai tes',
        scoresPart: 'Bagian tes',
        scoresValue: 'Nilai',
        scoresTotal: 'Jumlah',
        scoresWeighted: 'Nilai akhir',
        scoresPublished: 'Diumumkan {0}.',
        scoresNote: 'Nilai tes bukan satu-satunya penentu hasil seleksi.',
        resultTitle: 'Hasil seleksi',
        resultOutcome: 'Hasil',
        resultClass: 'Diterima di kelas',
        resultStaffNote: 'Catatan dari panitia',
        resultAnnounced: 'Diumumkan {0}.',
        resultRead: 'Baca Pengumuman',
        edit: 'Ubah alamat dan kontak',
        save: 'Simpan perubahan',
        sectionAddress: 'Alamat',
        sectionContact: 'Kontak',
    },
    Daftar: {
        fields: { address: 'Alamat', rt: 'RT', phone: 'Nomor HP calon murid', contact_phone: 'Nomor HP orang tua' },
    },
    Kartu: {
        checkTitle: 'Periksa kartu pendaftaran',
        validTitle: 'Kartu ini asli',
        invalidTitle: 'Kartu ini tidak berlaku',
        invalidText: 'Kode di kartu tidak kami kenali.',
        cancelledText: 'Pendaftaran ini sudah dibatalkan.',
        number: 'Nomor pendaftaran',
        name: 'Nama',
        className: 'Kelas',
        wave: 'Gelombang',
        openApplicant: 'Buka data pendaftar',
    },
};

const base = () => ({ ...sharedProps({ t: translations, auth: { user: null } }), site: siteChrome() });

export function cekStatusProps(overrides: Partial<CekStatusProps> = {}): CekStatusProps {
    return {
        ...base(),
        example: 'SPMB-2027-1-0012',
        old: { number: '', birth_date: '' },
        links: { action: '/cek-status', register: '/daftar', home: '/' },
        ...overrides,
    } as CekStatusProps;
}

export function document(overrides: Partial<ApplicantDocument> = {}): ApplicantDocument {
    return {
        id: 1,
        name: 'Pas foto',
        description: null,
        kind: 'upload',
        due: 'none',
        status: 'diunggah',
        statusLabel: 'Menunggu diperiksa',
        note: null,
        fileName: 'foto.jpg',
        receivedAt: null,
        canUpload: false,
        accept: ['image/jpeg', 'image/png'],
        formats: 'JPG atau PNG',
        maxBytes: 1024 * 1024,
        maxLabel: '1 MB',
        template: null,
        ...overrides,
    };
}

/** An announced admission result as the server sends it. */
export function admissionResult(overrides: Partial<AdmissionResult> = {}): AdmissionResult {
    return {
        outcome: 'diterima',
        outcomeLabel: 'Diterima',
        placed: true,
        className: 'Kelas Tahfidz',
        note: 'Selamat bergabung.',
        resultNote: 'Simpan halaman ini. Informasi daftar ulang akan diumumkan oleh panitia.',
        announcement: {
            title: 'Hasil Seleksi Gelombang 1',
            url: '/pengumuman/hasil-seleksi-gelombang-1',
            date: '20 Maret 2027',
        },
        ...overrides,
    };
}

export function dataProps(overrides: Partial<CekStatusDataProps> = {}): CekStatusDataProps {
    return {
        ...base(),
        registration: {
            number: 'SPMB-2027-1-0001',
            name: 'Ahmad Fauzi',
            className: 'Kelas Reguler',
            waveName: 'Gelombang 1',
            academicYear: '2027/2028',
            registeredAt: '2027-01-10',
            registeredAtLabel: '10 Januari 2027',
            method: 'Daftar sendiri',
            cancelled: false,
        },
        areas: [
            { key: 'registration', group: 'applicant', status: 'registered', label: 'Terdaftar', help: '' },
            { key: 'documents', group: 'documents', status: 'incomplete', label: 'Belum lengkap', help: '' },
            { key: 'result', group: 'result', status: 'none', label: 'Belum diumumkan', help: '' },
        ],
        result: null,
        documents: [
            document(),
            document({
                id: 2,
                name: 'Kartu Keluarga',
                status: 'perlu_diperbaiki',
                statusLabel: 'Perlu diperbaiki',
                note: 'Foto buram',
                canUpload: true,
            }),
            document({ id: 3, name: 'Rapor', kind: 'paper', due: 'registration', status: 'belum', fileName: null }),
        ],
        test: { schedule: null, pending: true, scores: null },
        card: { state: 'available', url: '/cek-status/kartu' },
        contact: [{ field: 'contact_phone', label: 'Nomor HP orang tua', value: '081234567890' }],
        links: {
            edit: '/cek-status/ubah',
            upload: '/cek-status/berkas',
            signOut: '/cek-status/keluar',
            home: '/',
            check: '/cek-status',
        },
        ...overrides,
    } as CekStatusDataProps;
}

export function ubahProps(overrides: Partial<CekStatusUbahProps> = {}): CekStatusUbahProps {
    return {
        ...base(),
        name: 'Ahmad Fauzi',
        number: 'SPMB-2027-1-0001',
        fields: { address: 'required', rt: 'optional', phone: 'optional', contact_phone: 'required' },
        values: { address: 'Jl. Melati 1', rt: '002', phone: '', contact_phone: '081234567890' },
        links: { action: '/cek-status/ubah', back: '/cek-status/data', home: '/' },
        ...overrides,
    } as CekStatusUbahProps;
}
