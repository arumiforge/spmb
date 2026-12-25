import type { KehadiranSesiProps, RosterRow, SessionCard, ShownPerson } from './types';

export const sessionCard = (overrides: Partial<SessionCard> = {}): SessionCard => ({
    id: 7,
    label: 'Sesi 1',
    date: '2027-03-10',
    day: 'Rabu, 10 Maret 2027',
    time: '08:00–10:00',
    endsAt: '10:00',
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

export const shownHere = (overrides: Partial<ShownPerson> = {}): ShownPerson => ({
    ...rosterRow(1, 'Budi Contoh'),
    state: 'here',
    photo: null,
    message: null,
    other: null,
    obstacle: null,
    ...overrides,
});

export const sessionProps = (overrides: Partial<KehadiranSesiProps> = {}): KehadiranSesiProps => ({
    title: 'Kehadiran Sesi 1',
    description: 'Rabu, 10 Maret 2027 · 08:00–10:00',
    breadcrumbs: [{ label: 'Tes' }, { label: 'Kehadiran Tes', url: '/admin/tes/kehadiran' }, { label: 'Sesi 1' }],
    session: { ...sessionCard(), full: false },
    roster: [
        rosterRow(1, 'Budi Contoh'),
        rosterRow(2, 'Citra Contoh', { status: 'present', attendedAt: '07:42' }),
        rosterRow(3, 'Dewi Contoh', { status: 'finished', attendedAt: '07:45' }),
    ],
    shown: null,
    abilities: { manage: false },
    actions: {
        scan: '/admin/tes/kehadiran/sesi/7/pindai',
        record: '/admin/tes/kehadiran/sesi/7/catat',
        remaining: '/admin/tes/kehadiran/sesi/7/sisa',
        move: '/admin/tes/kehadiran/sesi/7/pindah',
        sheet: null,
    },
    ...overrides,
});
