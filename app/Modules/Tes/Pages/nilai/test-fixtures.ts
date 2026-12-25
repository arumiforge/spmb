import { sessionCard } from '../kehadiran/test-fixtures';
import type { ComponentRow, ScoreSessionCard, SheetCell, SheetComponent, SheetRow } from './types';

/** Fictional data for the tests of the score pages. */
export const cell = (value = '', status: SheetCell['status'] = value === '' ? null : 'draft'): SheetCell => ({
    value,
    status,
    history: status === null ? null : '/admin/tes/nilai/riwayat/1',
});

export const akademik: SheetComponent = {
    id: 1,
    name: 'Akademik',
    kind: 'score',
    min: '0',
    max: '100',
    options: [],
};

export const baca: SheetComponent = {
    id: 2,
    name: 'Baca tulis',
    kind: 'grade',
    min: '',
    max: '',
    options: ['A', 'B', 'C'],
};

export const sheetRow = (overrides: Partial<SheetRow> = {}): SheetRow => ({
    id: 11,
    seat: 1,
    number: 'PMB-0011',
    name: 'Budi',
    attendance: 'present',
    canEnter: true,
    note: '',
    noteLocked: false,
    complete: false,
    cells: { 1: cell(), 2: cell() },
    ...overrides,
});

export const componentRow = (overrides: Partial<ComponentRow> = {}): ComponentRow => ({
    id: 1,
    name: 'Akademik',
    code: 'akademik',
    kind: 'score',
    min: '0',
    max: '100',
    weight: '2',
    options: [],
    active: true,
    used: false,
    actions: {
        update: '/pengaturan/nilai/1',
        toggle: '/pengaturan/nilai/1/aktif',
        destroy: '/pengaturan/nilai/1',
    },
    ...overrides,
});

export const scoreSession = (overrides: Partial<ScoreSessionCard> = {}): ScoreSessionCard => ({
    ...sessionCard(),
    url: '/admin/tes/nilai/sesi/7',
    complete: 0,
    ...overrides,
});
