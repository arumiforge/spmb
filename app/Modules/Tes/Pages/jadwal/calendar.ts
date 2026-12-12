/**
 * Month grid of the test calendar (Tes/Kalender): whole weeks from Monday to Sunday around one month, as
 * YYYY-MM-DD strings. Dates are counted in UTC so the browser's time zone never shifts a day.
 */

export interface GridDay {
    date: string;
    /** Day of the month, 1…31. */
    day: number;
    /** False for the days of the previous or next month that fill the first and last week. */
    inMonth: boolean;
}

const iso = (date: Date) => date.toISOString().slice(0, 10);

/** Weeks (Monday first) covering the month "YYYY-MM"; an invalid month gives no weeks. */
export function monthGrid(month: string): GridDay[][] {
    const match = /^(\d{4})-(0[1-9]|1[0-2])$/.exec(month);
    if (!match) {
        return [];
    }
    const year = Number(match[1]);
    const index = Number(match[2]) - 1;
    const first = new Date(Date.UTC(year, index, 1));
    const last = new Date(Date.UTC(year, index + 1, 0));
    // getUTCDay: 0 = Sunday … 6 = Saturday; Monday-first offsets.
    const start = new Date(first);
    start.setUTCDate(1 - ((first.getUTCDay() + 6) % 7));
    const end = new Date(last);
    end.setUTCDate(last.getUTCDate() + (6 - ((last.getUTCDay() + 6) % 7)));

    const weeks: GridDay[][] = [];
    for (const day = new Date(start); day <= end; day.setUTCDate(day.getUTCDate() + 1)) {
        let week = weeks[weeks.length - 1];
        if (!week || week.length === 7) {
            week = [];
            weeks.push(week);
        }
        week.push({ date: iso(day), day: day.getUTCDate(), inMonth: day.getUTCMonth() === index });
    }

    return weeks;
}

/** Number of days from `from` to `to` inclusive (0 when `to` is before `from` or a date is invalid). */
export function daysInRange(from: string, to: string): number {
    const a = Date.parse(`${from}T00:00:00Z`);
    const b = Date.parse(`${to}T00:00:00Z`);
    if (Number.isNaN(a) || Number.isNaN(b) || b < a) {
        return 0;
    }

    return Math.round((b - a) / 86_400_000) + 1;
}

/** Calendar address of a month: `/admin/tes/kalender?bulan=2027-06`. */
export function monthUrl(base: string, month: string): string {
    return `${base}?bulan=${encodeURIComponent(month)}`;
}

/** Session list filtered on one date (any time, past ones included). */
export function sessionsOnDateUrl(base: string, date: string): string {
    return `${base}?${new URLSearchParams({ 'filter[tanggal]': date }).toString()}`;
}

/** Add-session address with the date filled in. */
export function addSessionUrl(base: string, date: string): string {
    return `${base}?${new URLSearchParams({ tanggal: date }).toString()}`;
}

/** "Sabtu, 12 Juni 2027" for a YYYY-MM-DD date (Indonesian, as the server's TestSchedule::dayLabel). */
export function dayLabel(date: string): string {
    const time = Date.parse(`${date}T00:00:00Z`);
    if (Number.isNaN(time)) {
        return date;
    }

    return new Intl.DateTimeFormat('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        timeZone: 'UTC',
    }).format(new Date(time));
}
