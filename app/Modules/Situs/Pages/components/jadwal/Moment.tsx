import type { WaveMoment } from './types';

/**
 * A moment written by the server in the school's time zone and the page language (WaveSchedule::moment()), so SSR
 * and the browser print the same text. The time sits in `.ltr-isi`, so "08:00 WIB" keeps its order in Arabic.
 */
export function Moment({ moment, stacked = false }: { moment: WaveMoment; stacked?: boolean }) {
    if (stacked) {
        return (
            <time dateTime={moment.iso} className="flex flex-col">
                <span>{moment.date}</span>
                <span className="ltr-isi self-start text-muted-foreground">{moment.time}</span>
            </time>
        );
    }

    return (
        <time dateTime={moment.iso}>
            {moment.date}
            {' · '}
            <span className="ltr-isi whitespace-nowrap">{moment.time}</span>
        </time>
    );
}

/** A period ("Senin, 4 Januari 2027 · 08.00 WIB sampai Rabu, …") or a single moment. */
export function Period({ start, end, until }: { start: WaveMoment; end: WaveMoment | null; until: string }) {
    return (
        <>
            <Moment moment={start} />
            {end && (
                <>
                    {` ${until} `}
                    <Moment moment={end} />
                </>
            )}
        </>
    );
}
