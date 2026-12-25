import type { HasilSeleksiProps, OutcomeRow, PengaturanHasilProps, ResultRow, RowResult } from './types';

const URL = '/admin/hasil-seleksi';

export const rowResult = (overrides: Partial<RowResult> = {}): RowResult => ({
    outcomeId: 1,
    outcome: 'Diterima',
    classId: 5,
    className: 'Reguler',
    note: null,
    status: 'draft',
    attachable: false,
    announcement: null,
    ...overrides,
});

export const resultRow = (overrides: Partial<ResultRow> = {}): ResultRow => ({
    id: 1,
    number: 'REG-1',
    name: 'Budi Contoh',
    className: 'Reguler',
    waveName: 'Gelombang 1',
    url: '/admin/pendaftar/1',
    score: { total: '167,5', weighted: '85', recommendation: 'Perlu didampingi', draft: false },
    suggestion: null,
    result: null,
    ...overrides,
});

export function listProps(rows: ResultRow[], overrides: Partial<HasilSeleksiProps> = {}): HasilSeleksiProps {
    return {
        title: 'Hasil Seleksi',
        description: 'Tetapkan hasil.',
        breadcrumbs: [{ label: 'Hasil Seleksi' }],
        results: {
            data: rows,
            meta: {
                page: 1,
                perPage: 25,
                total: 40,
                lastPage: 2,
                sort: 'nomor',
                q: '',
                filters: {},
                sortable: ['nomor', 'nama', 'nilai', 'jumlah'],
                defaultSort: 'nomor',
                perPageOptions: [25, 50],
                defaultPerPage: 25,
            },
            counts: { total: 40, none: 10, draft: 20, approved: 7, published: 3, attachable: 7, draftVisible: 0 },
        },
        options: {
            waves: [],
            classes: [
                { value: '5', label: 'Reguler', active: true },
                { value: '6', label: 'Kelas lama', active: false },
            ],
            sessions: [],
            outcomes: [
                { id: 1, value: 'diterima', label: 'Diterima', placed: true, active: true },
                { id: 2, value: 'cadangan', label: 'Cadangan', placed: false, active: true },
                { id: 3, value: 'lama', label: 'Pilihan lama', placed: false, active: false },
            ],
            announcements: [
                { id: 8, title: 'Hasil gelombang 1', status: 'published', visible: true, publishAt: null, attached: 3 },
            ],
        },
        scores: true,
        limits: { note: 500, reasonMin: 5, reasonMax: 255, bulk: 3000 },
        abilities: { approve: true },
        actions: {
            decide: `${URL}/tetapkan`,
            approve: `${URL}/setujui`,
            reopen: `${URL}/buka`,
            attach: `${URL}/lampirkan`,
            settings: '/pengaturan/hasil-seleksi',
        },
        ...overrides,
    };
}

export const outcomeRow = (overrides: Partial<OutcomeRow> = {}): OutcomeRow => ({
    id: 1,
    code: 'diterima',
    label: { id: 'Diterima', en: 'Accepted' },
    placed: true,
    active: true,
    used: 0,
    actions: {
        update: '/pengaturan/hasil-seleksi/1',
        toggle: '/pengaturan/hasil-seleksi/1/aktif',
        delete: '/pengaturan/hasil-seleksi/1',
    },
    ...overrides,
});

export const settingsProps = (overrides: Partial<PengaturanHasilProps> = {}): PengaturanHasilProps => ({
    title: 'Hasil Seleksi',
    description: 'Atur pilihan hasil.',
    breadcrumbs: [{ label: 'Hasil Seleksi' }],
    outcomes: [
        outcomeRow(),
        outcomeRow({ id: 2, code: 'cadangan', label: { id: 'Cadangan' }, placed: false, used: 4 }),
    ],
    locales: ['id', 'en'],
    note: { id: 'Silakan daftar ulang.' },
    scores: { shown: false, url: '/pengaturan/alur' },
    limits: { label: 100, code: 30 },
    actions: {
        store: '/pengaturan/hasil-seleksi/tambah',
        reorder: '/pengaturan/hasil-seleksi/urutkan',
        note: '/pengaturan/hasil-seleksi/catatan',
        results: URL,
    },
    ...overrides,
});
