import type { ApprovalSession, NilaiPersetujuanProps, NilaiPersetujuanSesiProps, ScoreRow } from './types';

/** Fictional props for the tests of the Persetujuan Nilai pages. */

const URL = '/admin/tes/nilai/persetujuan';

export const approvalSession = (overrides: Partial<ApprovalSession> = {}): ApprovalSession => ({
    id: 1,
    day: 'Rabu, 10 Maret 2027',
    time: '08:00–10:00',
    label: '',
    room: 'Ruang 1',
    counts: { came: 4, draft: 3, approved: 2, published: 0 },
    url: `${URL}/sesi/1`,
    ...overrides,
});

export const listProps = (overrides: Partial<NilaiPersetujuanProps> = {}): NilaiPersetujuanProps => ({
    title: 'Persetujuan Nilai',
    description: 'Periksa nilai',
    breadcrumbs: [],
    sessions: [approvalSession()],
    filter: null,
    totals: { all: 1, drafts: 1 },
    hasComponents: true,
    links: { all: URL, drafts: `${URL}?saring=draf`, components: null },
    ...overrides,
});

const row = (overrides: Partial<ScoreRow>): ScoreRow => ({
    id: 1,
    number: 'SPMB-2027-0001',
    name: 'Budi Contoh',
    className: 'Reguler',
    seat: 1,
    attendance: 'present',
    values: [],
    total: null,
    weighted: null,
    entryNote: null,
    recommendation: null,
    ...overrides,
});

/** Budi has two drafts, Citra one draft and one approved value, Dewi an approved and a published one, Eko nothing. */
export const sessionProps = (overrides: Partial<NilaiPersetujuanSesiProps> = {}): NilaiPersetujuanSesiProps => ({
    title: 'Nilai Ruang 1',
    description: 'Rabu, 10 Maret 2027',
    breadcrumbs: [],
    components: [
        { id: 1, name: 'Matematika', weight: '2' },
        { id: 2, name: 'Mengaji', weight: null },
    ],
    rows: [
        row({
            values: [
                { id: 11, component: 1, value: '87,5', status: 'draft' },
                { id: 12, component: 2, value: 'Lancar', status: 'draft' },
            ],
            total: '87,5',
            weighted: '87,5',
            entryNote: 'Datang lebih awal',
        }),
        row({
            id: 2,
            number: 'SPMB-2027-0002',
            name: 'Citra Contoh',
            seat: 2,
            values: [
                { id: 21, component: 1, value: '70', status: 'draft' },
                { id: 22, component: 2, value: 'Lancar', status: 'approved' },
            ],
            recommendation: 'Perlu didampingi',
        }),
        row({
            id: 3,
            number: 'SPMB-2027-0003',
            name: 'Dewi Contoh',
            seat: 3,
            values: [
                { id: 31, component: 1, value: '90', status: 'approved' },
                { id: 32, component: 2, value: 'Lancar', status: 'published' },
            ],
        }),
        row({ id: 4, number: 'SPMB-2027-0004', name: 'Eko Contoh', seat: null, attendance: 'pending' }),
    ],
    parentsSeeScores: false,
    limits: { reasonMin: 5, textMax: 255 },
    abilities: { enter: true },
    actions: {
        approve: `${URL}/sesi/1/setujui`,
        publish: `${URL}/sesi/1/umumkan`,
        reopen: `${URL}/sesi/1/buka`,
        note: `${URL}/sesi/1/catatan`,
        entry: '/admin/tes/nilai/sesi/1',
    },
    ...overrides,
});
