/** Props of `Tes/JadwalPendaftar` as JadwalPendaftarPresenter sends them. */
export interface SessionFacts {
    /** `Rabu, 10 Maret 2027` */
    date: string;
    /** `08:00–10:00` */
    time: string;
    label: string | null;
    room: string;
    location: string | null;
    past: boolean;
}

export interface Seat extends SessionFacts {
    seatNumber: number | null;
    status: string;
    statusLabel: string;
    /** False once the applicant is recorded as present or finished. */
    movable: boolean;
}

export interface SessionChoice extends SessionFacts {
    id: number;
    quota: number;
    free: number;
    full: boolean;
}

export interface SeatChange {
    id: number;
    title: string;
    at: string;
    /** Null: done by the system. */
    by: string | null;
    from: string | null;
    to: string | null;
    reason: string | null;
}

export interface ReasonLimits {
    min: number;
    max: number;
}

/** One line for a session: `Rabu, 10 Maret 2027, 08:00–10:00`. */
export function sessionWhen(session: SessionFacts): string {
    return `${session.date}, ${session.time}`;
}

/** The sessions whose date, time, label, room or location holds every typed word; the chosen one always stays. */
export function matching(choices: SessionChoice[], search: string, chosen: number | null): SessionChoice[] {
    const words = search.toLowerCase().split(/\s+/).filter(Boolean);

    return choices.filter((choice) => {
        const text = [choice.date, choice.time, choice.label, choice.room, choice.location].join(' ').toLowerCase();

        return choice.id === chosen || words.every((word) => text.includes(word));
    });
}
