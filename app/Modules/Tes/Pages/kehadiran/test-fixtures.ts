import type { RosterRow, ScanResult, SessionCard } from './types';

export const sessionCard = (overrides: Partial<SessionCard> = {}): SessionCard => ({
    id: 7,
    label: 'Sesi 1',
    date: '2027-06-12',
    day: 'Sabtu, 12 Juni 2027',
    time: '07.30–09.30 WIB',
    room: 'Ruang 1',
    location: 'Gedung A',
    wave: null,
    quota: 20,
    active: true,
    state: 'now',
    counts: { seated: 3, present: 1, absent: 0, finished: 1, pending: 1 },
    url: '/admin/tes/kehadiran/sesi/7',
    ...overrides,
});

export const rosterRow = (id: number, name: string, overrides: Partial<RosterRow> = {}): RosterRow => ({
    id,
    seat: id,
    number: `PMB-2027-000${id}`,
    name,
    className: 'Kelas Reguler',
    status: 'pending',
    attendedAt: null,
    ...overrides,
});

export const scanHere = (overrides: Partial<ScanResult['applicant']> = {}): ScanResult => ({
    state: 'here',
    applicant: {
        id: 1,
        number: 'PMB-2027-0001',
        name: 'Budi Santoso',
        gender: 'L',
        className: 'Kelas Reguler',
        seat: 1,
        status: 'pending',
        attendedAt: null,
        photo: null,
        ...overrides,
    },
    message: null,
    other: null,
});
