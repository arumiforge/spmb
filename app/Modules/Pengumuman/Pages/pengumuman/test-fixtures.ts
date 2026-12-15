/** Test data for the announcement pages (tests only). */
import { sharedProps } from '@/components/admin/test-props';
import { siteChrome } from '@/components/public/fixtures';
import type { TableResult } from '@/lib/table-query';

import type {
    AnnouncementRow,
    PengumumanDetailProps,
    PengumumanFormProps,
    PengumumanProps,
    PublikPengumumanDetailProps,
    PublikPengumumanProps,
} from './types';

/** A part of Pengumuman.php, PengumumanPublik.php and Status.php, enough for the tests to read real sentences. */
export const translations = {
    App: { home: 'Beranda', breadcrumb: 'Breadcrumb' },
    Status: { announcement: { draft: 'Draf', approved: 'Terjadwal', published: 'Tayang' } },
    Pengumuman: {
        add: 'Tulis pengumuman',
        open: 'Lihat',
        openFor: 'Lihat pengumuman {0}',
        table: 'Daftar pengumuman',
        everyWave: 'Semua gelombang',
        state: { draft: 'Draf', scheduled: 'Terjadwal', live: 'Tayang' },
        kind: { general: 'Umum', result: 'Hasil seleksi' },
        filterStatus: 'Status',
        emptyTitle: 'Belum ada pengumuman',
        fieldKind: 'Jenis pengumuman',
        fieldWave: 'Gelombang',
        fieldTitle: 'Judul',
        fieldBody: 'Isi pengumuman',
        fieldPublishAt: 'Usulan waktu terbit',
        publishAtHelp: 'Tidak wajib. Waktu dalam {0}.',
        translations: 'Terjemahan (tidak wajib)',
        translationTitle: 'Judul ({0})',
        translationBody: 'Isi ({0})',
        languageNames: { id: 'Indonesia', en: 'Inggris', ar: 'Arab' },
        saveDraft: 'Simpan draf',
        saveChanges: 'Simpan perubahan',
        cancel: 'Batal',
        backToDraftNotice: 'Jika Anda menyimpan perubahan, pengumuman kembali menjadi draf.',
        resultNotice: 'Daftar calon murid dan hasil seleksinya diatur di halaman Hasil Seleksi.',
        resultLink: 'Buka Hasil Seleksi',
        titleRequired: 'Judul wajib diisi.',
        titleTooLong: 'Judul paling banyak {0} huruf.',
        bodyRequired: 'Isi pengumuman wajib diisi.',
        bodyTooLong: 'Isi pengumuman paling banyak {0} huruf.',
        preview: 'Pratinjau',
        details: 'Keterangan',
        noTranslation: 'Belum diterjemahkan.',
        edit: 'Ubah',
        delete: 'Hapus',
        approve: 'Setujui dan jadwalkan',
        return: 'Kembalikan ke draf',
        publishNow: 'Terbitkan sekarang',
        viewPublic: 'Lihat di website',
        back: 'Kembali ke daftar',
        draftHint: 'Pengumuman ini masih draf.',
        draftHintWriter: 'Minta Admin Sekolah menyetujuinya.',
        scheduledHint: 'Tampil otomatis pada {0}.',
        liveHint: 'Pengumuman ini sedang tampil di website.',
        approveTitle: 'Setujui pengumuman "{0}"?',
        approveField: 'Waktu terbit',
        approveHelp: 'Waktu dalam {0}.',
        approveConfirm: 'Setujui',
        returnTitle: 'Kembalikan "{0}" ke draf?',
        reasonLabel: 'Alasan',
        reasonHelp: 'Tulis singkat.',
        reasonRequired: 'Tulis alasan, paling sedikit {0} huruf.',
        reasonTooLong: 'Alasan paling banyak {0} huruf.',
        publishTitle: 'Terbitkan "{0}" sekarang?',
        publishText: 'Pengumuman langsung tampil di website.',
        publishConfirm: 'Terbitkan',
        deleteTitle: 'Hapus draf "{0}"?',
        deleteConfirm: 'Hapus',
    },
    PengumumanPublik: {
        title: 'Pengumuman',
        academicYear: 'Tahun Ajaran {0}',
        intro: 'Kabar terbaru dari panitia pendaftaran.',
        emptyTitle: 'Belum ada pengumuman',
        emptyText: 'Silakan cek lagi nanti.',
        publishedOn: 'Diterbitkan {0}',
        readMore: 'Baca selengkapnya',
        readMoreFor: 'Baca selengkapnya: {0}',
        kindResult: 'Hasil seleksi',
        resultHint: 'Hasil seleksi hanya bisa dilihat di halaman Cek Status.',
        checkStatus: 'Buka Cek Status',
        allNews: 'Semua pengumuman',
        pagination: 'Halaman pengumuman',
        previous: 'Sebelumnya',
        next: 'Berikutnya',
        pageOf: 'Halaman {0} dari {1}',
    },
};

export function row(overrides: Partial<AnnouncementRow> = {}): AnnouncementRow {
    return {
        id: 3,
        title: 'Jadwal tes gelombang 1',
        kind: 'general',
        wave: 'Gelombang 1',
        state: 'scheduled',
        statusCode: 'approved',
        publishLabel: 'Terjadwal 5 Januari 2027, 08.00 WIB',
        url: '/admin/pengumuman/3',
        ...overrides,
    };
}

export function table<T>(data: T[]): TableResult<T> {
    return {
        data,
        meta: {
            page: 1,
            perPage: 25,
            total: data.length,
            lastPage: 1,
            sort: '-diubah',
            q: '',
            filters: {},
            sortable: ['judul', 'terbit', 'diubah'],
            defaultSort: '-diubah',
            perPageOptions: [10, 25, 50, 100],
            defaultPerPage: 25,
        },
    };
}

export function listProps(overrides: Partial<PengumumanProps> = {}): PengumumanProps {
    return {
        ...sharedProps({ t: translations }),
        year: { id: 1, code: '2027/2028' },
        years: [{ id: 1, code: '2027/2028', current: true }],
        announcements: table([
            row(),
            row({
                id: 4,
                title: 'Draf libur',
                state: 'draft',
                statusCode: 'draft',
                publishLabel: 'Belum diatur',
                wave: null,
                url: '/admin/pengumuman/4',
            }),
        ]),
        options: { waves: [{ value: 'tanpa', label: 'Tanpa gelombang' }] },
        canApprove: true,
        links: { index: '/admin/pengumuman', create: '/admin/pengumuman/tambah?tahun=1' },
        ...overrides,
    } as PengumumanProps;
}

export function formProps(overrides: Partial<PengumumanFormProps> = {}): PengumumanFormProps {
    return {
        ...sharedProps({ t: translations }),
        year: { id: 1, code: '2027/2028' },
        editing: null,
        values: {
            academic_year_id: '1',
            kind: 'general',
            wave_id: '',
            title: '',
            body: '',
            publish_at: '',
            title_en: '',
            body_en: '',
            title_ar: '',
            body_ar: '',
        },
        waves: [{ value: '7', label: 'Gelombang 1' }],
        locales: ['en', 'ar'],
        timezone: 'WIB',
        limits: { title: 200, body: 20000 },
        links: {
            action: '/admin/pengumuman/tambah',
            cancel: '/admin/pengumuman',
            hasilSeleksi: '/admin/hasil-seleksi',
        },
        ...overrides,
    } as PengumumanFormProps;
}

export function detailProps(
    overrides: Partial<PengumumanDetailProps> = {},
    announcement: Partial<PengumumanDetailProps['announcement']> = {},
): PengumumanDetailProps {
    return {
        ...sharedProps({ t: translations }),
        announcement: {
            id: 3,
            title: 'Jadwal tes',
            kind: 'general',
            wave: null,
            state: 'draft',
            statusCode: 'draft',
            publishLabel: 'Belum diatur',
            publishWhen: null,
            slug: 'jadwal-tes',
            writer: 'Ani Wijaya, 3 Januari 2027, 09.00 WIB',
            approver: null,
            updated: '3 Januari 2027, 09.00 WIB',
            versions: [
                {
                    locale: 'id',
                    label: 'Indonesia',
                    dir: 'ltr',
                    translated: true,
                    title: 'Jadwal tes',
                    html: '<p>Tes mulai <strong>08.00</strong>.</p>',
                },
                {
                    locale: 'ar',
                    label: 'Arab',
                    dir: 'rtl',
                    translated: false,
                    title: 'Jadwal tes',
                    html: '<p>Tes mulai.</p>',
                },
            ],
            ...announcement,
        },
        approveAt: '2027-01-05T08:00',
        timezone: 'WIB',
        limits: { reasonMin: 5, reasonMax: 255 },
        canApprove: true,
        links: {
            back: '/admin/pengumuman?tahun=1',
            edit: '/admin/pengumuman/3/ubah',
            delete: '/admin/pengumuman/3/hapus',
            approve: '/admin/pengumuman/3/setujui',
            return: null,
            publish: '/admin/pengumuman/3/terbitkan',
            public: null,
            hasilSeleksi: null,
        },
        ...overrides,
    } as PengumumanDetailProps;
}

const publicLinks = { home: '/', list: '/pengumuman', checkStatus: '/cek-status' };

export function publicListProps(overrides: Partial<PublikPengumumanProps> = {}): PublikPengumumanProps {
    return {
        ...sharedProps({ t: translations, auth: { user: null } }),
        site: siteChrome(),
        announcements: [
            {
                slug: 'hasil-gelombang-1',
                title: 'Hasil seleksi gelombang 1',
                excerpt: 'Hasil seleksi gelombang 1 sudah bisa dilihat di halaman Cek Status.',
                date: '6 Januari 2027',
                isoDate: '2027-01-06',
                kind: 'result',
                url: '/pengumuman/hasil-gelombang-1',
            },
            {
                slug: 'jadwal-tes',
                title: 'Jadwal tes gelombang 1',
                excerpt: 'Tes mulai pukul 08.00.',
                date: '2 Januari 2027',
                isoDate: '2027-01-02',
                kind: 'general',
                url: '/pengumuman/jadwal-tes',
            },
        ],
        pagination: { page: 2, lastPage: 3, total: 25, previous: '/pengumuman', next: '/pengumuman?halaman=3' },
        academicYear: '2027/2028',
        links: publicLinks,
        ...overrides,
    } as PublikPengumumanProps;
}

export function publicDetailProps(
    announcement: Partial<PublikPengumumanDetailProps['announcement']> = {},
): PublikPengumumanDetailProps {
    return {
        ...sharedProps({ t: translations, auth: { user: null } }),
        site: siteChrome(),
        announcement: {
            slug: 'jadwal-tes',
            title: 'Jadwal tes gelombang 1',
            html: '<p>Tes mulai <strong>08.00</strong>.</p>',
            date: '2 Januari 2027',
            isoDate: '2027-01-02',
            kind: 'general',
            ...announcement,
        },
        links: publicLinks,
    } as PublikPengumumanDetailProps;
}
