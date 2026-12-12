/** Props and rows of the Tes schedule pages (rooms, calendar, sessions, generator). Keep in step with the
 * controllers Modules\Tes\Controllers\{Ruang,Kalender,Sesi}. */
import type { TableResult } from '@/lib/table-query';
import type { PageProps } from '@/types';

export interface Option {
    value: string;
    label: string;
}

export interface RoomRow {
    id: number;
    name: string;
    capacity: number;
    location: string;
    sortOrder: number;
    active: boolean;
    /** Sessions (not deleted) held in the room. */
    sessions: number;
    /** `delete` is null while sessions use the room. */
    links: { update: string; toggle: string; delete: string | null };
}

export type RuangProps = PageProps<{
    rooms: RoomRow[];
    /** Dialog to open on load: a room id, 'new' or none. */
    editing: number | 'new' | null;
    limits: { capacityMax: number; nameMax: number; locationMax: number; orderMax: number };
    links: { index: string; create: string; sessions: string };
}>;

export interface CalendarSession {
    id: number;
    time: string;
    label: string;
    room: string;
    filled: number;
    quota: number;
    active: boolean;
}

export interface CalendarDay {
    date: string;
    day: string;
    sessions: CalendarSession[];
    filled: number;
    quota: number;
}

export interface Holiday {
    id: number;
    date: string;
    day: string;
    note: string;
    delete: string;
}

export type KalenderProps = PageProps<{
    month: string;
    monthLabel: string;
    prev: string;
    next: string;
    thisMonth: string;
    today: string;
    days: CalendarDay[];
    holidays: Holiday[];
    upcoming: Holiday[];
    summary: { days: number; sessions: number; filled: number; quota: number };
    limits: { rangeMax: number; noteMax: number };
    links: { calendar: string; addHoliday: string; sessions: string; addSession: string; generator: string };
}>;

export interface SessionRow {
    id: number;
    date: string;
    day: string;
    time: string;
    startsAt: string;
    endsAt: string;
    label: string;
    notes: string;
    room: { id: number; name: string };
    wave: { id: number; name: string } | null;
    quota: number;
    filled: number;
    free: number;
    active: boolean;
    past: boolean;
    /** `delete` is null while any applicant is recorded in the session. */
    links: { update: string; toggle: string; delete: string | null };
}

export interface FormRoom {
    id: number;
    name: string;
    capacity: number;
    active?: boolean;
}

export type SesiProps = PageProps<{
    sessions: TableResult<SessionRow>;
    /** The academic year has at least one session (past ones included). */
    hasAny: boolean;
    options: { dates: Option[]; waves: Option[]; rooms: Option[] };
    form: {
        rooms: FormRoom[];
        waves: Option[];
        defaults: { test_date: string; starts_at: string; ends_at: string; room_id: string };
        duration: number;
        quotaMax: number;
    };
    editing: SessionRow | 'new' | null;
    today: string;
    links: { index: string; create: string; generator: string; calendar: string; rooms: string };
}>;

export interface GeneratorValues {
    date_from: string;
    date_to: string;
    weekdays: string[];
    slots: { start: string; end: string }[];
    rooms: string[];
    wave_id: string;
    label: string;
}

/** The input SessionGenerator::preview() normalised: what "Buat N sesi" sends. */
export interface GeneratorInput {
    date_from: string;
    date_to: string;
    weekdays: number[];
    slots: { start: string; end: string }[];
    rooms: number[];
    wave_id: number | null;
    label: string;
}

export interface PreviewDay {
    date: string;
    day: string;
    sessions: number;
    seats: number;
    /** The day's first sessions (at most 40). */
    rows: { time: string; room: string; label: string; quota: number }[];
}

export interface GeneratorPreview {
    count: number;
    seats: number;
    days: PreviewDay[];
    skippedHolidays: { date: string; day: string; note: string }[];
    skippedOverlaps: { date: string; day: string; time: string; room: string; conflict: string }[];
    input: GeneratorInput;
}

export interface GeneratorLimits {
    maxSlots: number;
    maxDays: number;
    maxSessions: number;
    duration: number;
}

export type SesiBuatBanyakProps = PageProps<{
    values: GeneratorValues;
    preview: GeneratorPreview | null;
    rooms: FormRoom[];
    waves: Option[];
    limits: GeneratorLimits;
    links: { preview: string; create: string; sessions: string; rooms: string; calendar: string };
}>;
